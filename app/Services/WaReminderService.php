<?php

namespace App\Services;

use App\Adapters\WhatsApp\WhatsAppAdapter;
use App\Models\Resident;
use App\Models\Setting;
use App\Models\WaReminder;
use App\Models\WaTemplate;
use Illuminate\Support\Carbon;

/**
 * Pengingat WhatsApp (design.md 8.9). H-3 & H+1 jatuh tempo, jendela kirim operasional,
 * hormati opt-out, jangan kirim ganda, kegagalan tidak memblokir transaksi.
 */
class WaReminderService
{
    public function __construct(private WhatsAppAdapter $adapter) {}

    private function windowOpen(): bool
    {
        $now = local_now();
        $start = Carbon::parse($now->toDateString().' '.Setting::get('wa_start', '08:00'), coop_tz());
        $end = Carbon::parse($now->toDateString().' '.Setting::get('wa_end', '20:00'), coop_tz());

        return $now->between($start, $end);
    }

    /** Buat jadwal pengingat untuk semua tagihan terbuka yang relevan (idempoten). */
    public function schedule(): int
    {
        if (! Setting::get('wa_enabled', true)) {
            return 0;
        }
        $n = 0;
        $today = local_now()->startOfDay();
        $groups = \App\Models\DebtInvoice::where('status', 'OPEN')->where('remaining_amount', '>', 0)
            ->get()->groupBy(fn ($i) => $i->resident_id.'|'.$i->due_date->toDateString());

        foreach ($groups as $key => $invoices) {
            [$rid, $due] = explode('|', $key);
            $dueDate = Carbon::parse($due, coop_tz())->startOfDay();
            foreach (['H-3' => $dueDate->copy()->subDays(3), 'H+1' => $dueDate->copy()->addDay()] as $type => $day) {
                if ($day->lt($today)) {
                    continue;
                }
                $at = Carbon::parse($day->toDateString().' '.Setting::get('wa_start', '08:00'), coop_tz())->utc();
                $created = WaReminder::firstOrCreate(
                    ['resident_id' => $rid, 'due_date' => $due, 'schedule_type' => $type],
                    ['scheduled_at' => $at, 'status' => 'SCHEDULED']
                );
                if ($created->wasRecentlyCreated) {
                    $n++;
                }
            }
        }

        return $n;
    }

    /** Kirim yang sudah jatuh jadwal & dalam jendela waktu. Mengembalikan jumlah terkirim. */
    public function dispatchDue(): int
    {
        if (! Setting::get('wa_enabled', true) || ! $this->windowOpen()) {
            return 0;
        }
        $sent = 0;
        $template = WaTemplate::where('code', 'reminder_due')->where('status', 'active')->first();

        WaReminder::whereIn('status', ['SCHEDULED', 'QUEUED'])->where('scheduled_at', '<=', now())->with('resident')->each(function (WaReminder $rem) use (&$sent, $template) {
            $r = $rem->resident;
            if ($r->wa_opt_out || ! $r->wa_consent) {
                $rem->update(['status' => 'OPTED_OUT', 'error_code' => 'WA_OPTED_OUT']);

                return;
            }
            $open = $r->openInvoices()->whereDate('due_date', $rem->due_date)->sum('remaining_amount');
            if ($open <= 0 || ! $template) {
                $rem->update(['status' => 'CANCELLED']); // sudah lunas / tak ada template

                return;
            }
            $vars = [
                'nama_warga' => $r->name,
                'nama_koperasi' => Setting::get('coop_name'),
                'total_tagihan' => rupiah($open),
                'tanggal_jatuh_tempo' => fmt_day($rem->due_date),
                'kontak_koperasi' => Setting::get('coop_contact'),
            ];
            $res = $this->adapter->sendTemplate($r->phone, 'reminder_due', $vars, 'wa-'.$rem->id.'-'.$rem->attempts);
            $rem->attempts++;
            if ($res['status'] === 'FAILED') {
                $rem->update(['status' => 'FAILED', 'error_code' => $res['error_code'], 'attempts' => $rem->attempts]);
                AuditService::log('wa.failed', $rem, null, ['error' => $res['error_code']], null, null, null, null);

                return;
            }
            $rem->update([
                'status' => $res['status'], 'provider_message_id' => $res['message_id'],
                'sent_at' => now(), 'attempts' => $rem->attempts, 'error_code' => null,
            ]);
            $sent++;
        });

        return $sent;
    }

    /** Pesan WA yang gagal boleh dijadwalkan ulang manual oleh Manager. */
    public function retry(WaReminder $rem): void
    {
        if ($rem->status === 'FAILED') {
            $rem->update(['status' => 'SCHEDULED', 'scheduled_at' => now()]);
        }
    }

    /** Webhook opt-out (STOP). */
    public function handleWebhook(string $payload, ?string $signature): bool
    {
        $ev = $this->adapter->verifyWebhook($payload, $signature);
        if ($ev['event'] !== 'opt_out' || $ev['phone'] === '') {
            return false;
        }
        $r = Resident::where('phone', $ev['phone'])->first();
        if ($r) {
            app(ResidentService::class)->setWaOptOut($r, auth()->user() ?? new \App\Models\User(['name' => 'webhook', 'role' => 'system']), true);
        }

        return (bool) $r;
    }
}

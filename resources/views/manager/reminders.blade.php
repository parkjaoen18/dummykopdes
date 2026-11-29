@extends('layouts.app')
@section('title', 'Pengingat WA')
@section('heading', 'Pengingat WhatsApp')
@section('content')
<div class="grid lg:grid-cols-3 gap-4">
    @can('wa.manage_schedule')
    <div class="card h-fit">
        <h3 class="mb-2">Pengaturan operasional</h3>
        <form method="POST" action="{{ route('manager.reminders.settings') }}" class="space-y-3">@csrf
            <label class="flex items-center gap-2"><input type="checkbox" name="wa_enabled" value="1" @checked($enabled)> Pengingat otomatis aktif</label>
            <div class="grid grid-cols-2 gap-2">
                <div><label class="label">Mulai kirim</label><input type="time" name="wa_start" class="input" value="{{ $start }}" min="{{ $sysStart }}" max="{{ $sysEnd }}" required></div>
                <div><label class="label">Akhir kirim</label><input type="time" name="wa_end" class="input" value="{{ $end }}" min="{{ $sysStart }}" max="{{ $sysEnd }}" required></div>
            </div>
            <p class="help">Batas sistem (Superadmin): {{ $sysStart }}–{{ $sysEnd }}. Jadwal: H-3 dan H+1 jatuh tempo.</p>
            <button class="btn btn-primary w-full">Simpan</button>
        </form>
    </div>
    @endcan

    <div class="card-flat lg:col-span-2 overflow-x-auto">
        <div class="p-3 flex gap-2 flex-wrap border-b border-line">
            @foreach ([null => 'Semua', 'SCHEDULED' => 'Terjadwal', 'SENT_TO_PROVIDER' => 'Terkirim', 'FAILED' => 'Gagal', 'CANCELLED' => 'Dibatalkan', 'OPTED_OUT' => 'Opt-out'] as $k => $l)
                <a href="{{ route('manager.reminders', ['status' => $k]) }}" class="btn btn-sm {{ $status === $k ? 'btn-primary' : 'btn-secondary' }}">{{ $l }}</a>
            @endforeach
        </div>
        <table class="tbl"><thead><tr><th>Dijadwalkan</th><th>Warga</th><th>Jenis</th><th>Jatuh tempo</th><th>Status</th><th></th></tr></thead><tbody>
        @forelse ($reminders as $w)
            <tr><td>{{ fmt_dt($w->scheduled_at) }}</td><td>{{ $w->resident->name }}</td><td>{{ $w->schedule_type }}</td><td>{{ fmt_day($w->due_date) }}</td>
                <td><x-badge :s="$w->status"/>@if($w->error_code)<div class="text-xs text-danger">{{ $w->error_code }}</div>@endif</td>
                <td>@if ($w->status === 'FAILED')@can('wa.manage_schedule')<form method="POST" action="{{ route('manager.reminders.resend', $w) }}">@csrf<button class="btn btn-secondary btn-sm">Kirim ulang</button></form>@endcan @endif</td></tr>
        @empty
            <tr><td colspan="6" class="text-center text-ink2 py-8">Belum ada pengingat.</td></tr>
        @endforelse
        </tbody></table>
        <div class="p-3">{{ $reminders->links() }}</div>
    </div>
</div>
@endsection

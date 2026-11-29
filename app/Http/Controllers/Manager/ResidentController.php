<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\DebtInvoice;
use App\Models\DebtPayment;
use App\Models\Resident;
use App\Services\AuditService;
use App\Services\ResidentService;
use Illuminate\Http\Request;

class ResidentController extends Controller
{
    public function __construct(private ResidentService $residents) {}

    public function index(Request $request)
    {
        $today = local_now()->toDateString();
        $q = Resident::query();
        if ($s = trim((string) $request->query('q'))) {
            preg_match('/^\d{16}$/', $s) ? $q->where('nik_hash', Resident::hashNik($s)) : $q->where('name', 'like', "%$s%");
        }
        $filter = $request->query('filter', 'all');
        match ($filter) {
            'active' => $q->where('status', 'ACTIVE'),
            'pending' => $q->where('status', 'PENDING_VERIFICATION'),
            'blocked' => $q->whereIn('status', ['BLOCKED_OVERDUE', 'BLOCKED_LIMIT']),
            'overdue' => $q->whereHas('invoices', fn ($i) => $i->where('status', 'OPEN')->whereDate('due_date', '<', $today)),
            'due_soon' => $q->whereHas('invoices', fn ($i) => $i->where('status', 'OPEN')->whereBetween('due_date', [$today, now(coop_tz())->addDays(7)->toDateString()])),
            default => null,
        };
        if ($filter === 'largest') {
            $q->orderByDesc('outstanding_amount_cache');
        } else {
            $q->orderBy('name');
        }
        $list = $q->paginate(25)->withQueryString();
        $nearest = DebtInvoice::where('status', 'OPEN')->whereIn('resident_id', $list->pluck('id'))
            ->selectRaw('resident_id, MIN(due_date) as due')->groupBy('resident_id')->pluck('due', 'resident_id');

        return view('manager.residents.index', ['residents' => $list, 'nearest' => $nearest, 'filter' => $filter]);
    }

    public function show(Resident $resident)
    {
        $resident->refresh();

        return view('manager.residents.show', [
            'r' => $resident,
            'outstanding' => $resident->outstanding(),
            'invoices' => DebtInvoice::with('transaction')->where('resident_id', $resident->id)->latest('due_date')->get(),
            'payments' => DebtPayment::with('cashier')->where('resident_id', $resident->id)->latest()->limit(30)->get(),
            'fullNik' => session('revealed_nik_'.$resident->id),
        ]);
    }

    public function limit(Request $request, Resident $resident)
    {
        $d = $request->validate(['limit_amount' => 'required|integer|min:0']);
        $this->residents->setLimit($resident, $this->user(), (int) $d['limit_amount']);

        return $this->ok('Limit utang diperbarui.');
    }

    public function exception(Request $request, Resident $resident)
    {
        $d = $request->validate(['reason' => 'required|string|min:10|max:300']);
        $this->residents->grantException($resident, $this->user(), $d['reason']);

        return $this->ok('Pengecualian untuk SATU transaksi utang diberikan (berlaku 24 jam).');
    }

    /** NIK lengkap hanya ditampilkan sekali di sesi flash dan SELALU diaudit. */
    public function revealNik(Resident $resident)
    {
        AuditService::log('resident.view_full_nik', $resident, null, null, 'Akses NIK lengkap');

        return back()->with('revealed_nik_'.$resident->id, $resident->fullNik());
    }

    public function wa(Request $request, Resident $resident)
    {
        $this->residents->setWaOptOut($resident, $this->user(), $request->boolean('opt_out'));

        return $this->ok($request->boolean('opt_out') ? 'Warga ditandai berhenti menerima WA (opt-out).' : 'Opt-out WA dicabut.');
    }
}

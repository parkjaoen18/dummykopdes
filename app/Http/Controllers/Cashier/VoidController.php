<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\VoidRequest;
use App\Services\VoidService;
use Illuminate\Http\Request;

class VoidController extends Controller
{
    public function __construct(private VoidService $voids) {}

    public function index()
    {
        $u = $this->user();

        return view('cashier.void', [
            'transactions' => Transaction::where('cashier_id', $u->id)->where('status', 'FINAL')->latest()->limit(30)->get(),
            'requests' => VoidRequest::with('transaction')->where('requested_by', $u->id)->latest()->limit(20)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['transaction_id' => 'required|integer|exists:transactions,id', 'reason' => 'required|string|min:10|max:500']);
        $vr = $this->voids->request($this->user(), Transaction::findOrFail($data['transaction_id']), $data['reason']);

        return redirect()->route('cashier.void')->with('success', 'Permintaan void diajukan. Transaksi tetap berlaku sampai Manager menyetujui.')->with('highlight', $vr->id);
    }

    /** Otorisasi PIN Manager di perangkat kasir. */
    public function pin(Request $request, VoidRequest $voidRequest)
    {
        abort_unless($voidRequest->requested_by === $this->user()->id, 403);
        $data = $request->validate(['manager_username' => 'required|string', 'pin' => 'required|digits:6']);
        $tx = $this->voids->approveWithPin($voidRequest, $data['manager_username'], $data['pin']);

        return redirect()->route('cashier.void')->with('success', "Void {$tx->receipt_number} disetujui dan diterapkan.");
    }

    public function cancel(VoidRequest $voidRequest)
    {
        $this->voids->cancel($voidRequest, $this->user());

        return $this->ok('Permintaan void dibatalkan.');
    }
}

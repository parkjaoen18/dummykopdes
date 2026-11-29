<?php

namespace Tests\Feature;

use App\Exceptions\KopdesException;
use App\Models\DebtInvoice;
use App\Models\Transaction;
use App\Services\CheckoutService;
use App\Services\DebtService;
use App\Services\ShiftService;
use App\Services\VoidService;
use Tests\TestCase;

class VoidAndShiftTest extends TestCase
{
    private function cashSale($k, $shift, $unit, int $qty = 2, int $received = 100000): Transaction
    {
        return app(CheckoutService::class)->finalize($k, $shift, [['unit_id' => $unit->id, 'qty' => $qty]], 'CASH', ['received' => $received]);
    }

    public function test_pending_void_request_changes_nothing(): void
    {
        $k = $this->makeUser('kasir');
        $shift = $this->openShift($k);
        [$p, $base] = $this->makeProduct(stock: 10);
        $tx = $this->cashSale($k, $shift, $base);

        app(VoidService::class)->request($k, $tx, 'Salah input barang oleh kasir');

        $this->assertSame('FINAL', $tx->fresh()->status);
        $this->assertSame(8, (int) $p->fresh()->stock);
    }

    public function test_void_reason_min_length_and_ownership(): void
    {
        $k = $this->makeUser('kasir');
        $other = $this->makeUser('kasir');
        $shift = $this->openShift($k);
        [, $base] = $this->makeProduct();
        $tx = $this->cashSale($k, $shift, $base);

        try {
            app(VoidService::class)->request($k, $tx, 'pendek');
            $this->fail();
        } catch (KopdesException $e) {
            $this->assertSame('VALIDATION_ERROR', $e->errorCode);
        }
        $this->expectException(KopdesException::class);
        app(VoidService::class)->request($other, $tx, 'Alasan cukup panjang sekali');
    }

    public function test_duplicate_pending_void_is_rejected(): void
    {
        $k = $this->makeUser('kasir');
        $shift = $this->openShift($k);
        [, $base] = $this->makeProduct();
        $tx = $this->cashSale($k, $shift, $base);
        $svc = app(VoidService::class);
        $svc->request($k, $tx, 'Alasan cukup panjang sekali');

        $this->expectException(KopdesException::class);
        $svc->request($k, $tx, 'Alasan cukup panjang lagi');
    }

    public function test_void_approved_with_manager_pin_restores_stock(): void
    {
        $k = $this->makeUser('kasir');
        $m = $this->makeUser('manager');
        $shift = $this->openShift($k);
        [$p, $base] = $this->makeProduct(stock: 10);
        $tx = $this->cashSale($k, $shift, $base);
        $svc = app(VoidService::class);
        $vr = $svc->request($k, $tx, 'Pelanggan batal membeli barang');

        $svc->approveWithPin($vr, $m->username, '123456');

        $this->assertSame('VOID', $tx->fresh()->status);
        $this->assertSame(10, (int) $p->fresh()->stock);
        $this->assertSame('APPLIED', $vr->fresh()->status);
    }

    public function test_wrong_pin_five_times_locks_manager(): void
    {
        $k = $this->makeUser('kasir');
        $m = $this->makeUser('manager');
        $shift = $this->openShift($k);
        [, $base] = $this->makeProduct();
        $tx = $this->cashSale($k, $shift, $base);
        $svc = app(VoidService::class);
        $vr = $svc->request($k, $tx, 'Pelanggan batal membeli barang');

        for ($i = 0; $i < 5; $i++) {
            try {
                $svc->approveWithPin($vr, $m->username, '000000');
            } catch (KopdesException $e) {
            }
        }
        $this->assertNotNull($m->fresh()->pin_locked_until);

        try { // PIN benar pun ditolak saat terkunci
            $svc->approveWithPin($vr, $m->username, '123456');
            $this->fail();
        } catch (KopdesException $e) {
            $this->assertSame('PIN_LOCKED', $e->errorCode);
        }
        $this->assertSame('FINAL', $tx->fresh()->status);
    }

    public function test_voiding_debt_sale_voids_invoice_unless_partially_paid(): void
    {
        $k = $this->makeUser('kasir');
        $m = $this->makeUser('manager');
        $shift = $this->openShift($k);
        [, $base] = $this->makeProduct(stock: 50, price: 10000);
        $r = $this->makeResident(1000000);
        $co = app(CheckoutService::class);
        $a = $co->finalize($k, $shift, [['unit_id' => $base->id, 'qty' => 2]], 'DEBT', ['resident_id' => $r->id]);
        $b = $co->finalize($k, $shift, [['unit_id' => $base->id, 'qty' => 2]], 'DEBT', ['resident_id' => $r->id]);
        $svc = app(VoidService::class);

        $svc->approveWithPin($svc->request($k, $a, 'Salah warga, dibatalkan'), $m->username, '123456');
        $this->assertSame('VOID', DebtInvoice::where('transaction_id', $a->id)->first()->status);
        $this->assertSame(20000, $r->fresh()->outstanding());

        DebtInvoice::where('transaction_id', $b->id)->update(['remaining_amount' => 15000]); // sebagian terbayar
        $vr = $svc->request($k, $b, 'Dibatalkan setelah cicilan');
        $this->expectException(KopdesException::class);
        $svc->approveWithPin($vr, $m->username, '123456');
    }

    public function test_shift_close_with_discrepancy_requires_note(): void
    {
        $k = $this->makeUser('kasir');
        $shift = $this->openShift($k, 100000);
        [, $base] = $this->makeProduct(price: 3000);
        $this->cashSale($k, $shift, $base, 2, 10000); // +6000 tunai
        $svc = app(ShiftService::class);
        $this->assertSame(106000, $svc->summary($shift->fresh())['expected_cash']);

        try {
            $svc->close($shift->fresh(), $k, 105000, null);
            $this->fail();
        } catch (KopdesException $e) {
            $this->assertSame('VALIDATION_ERROR', $e->errorCode);
        }
        $closed = $svc->close($shift->fresh(), $k, 105000, 'Kurang seribu, kembalian');
        $this->assertSame(-1000, (int) $closed->discrepancy);
    }

    public function test_only_one_active_shift_per_cashier(): void
    {
        $k = $this->makeUser('kasir');
        $this->openShift($k);
        $this->expectException(KopdesException::class);
        $this->openShift($k);
    }

    public function test_cashier_cannot_approve_void_via_http(): void
    {
        $k = $this->makeUser('kasir');
        $this->actingAs($k)->get('/manager/approvals')->assertForbidden();
    }
}

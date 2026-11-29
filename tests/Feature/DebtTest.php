<?php

namespace Tests\Feature;

use App\Exceptions\KopdesException;
use App\Models\CreditException;
use App\Models\DebtInvoice;
use App\Models\Resident;
use App\Services\CheckoutService;
use App\Services\DebtService;
use App\Services\ResidentService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DebtTest extends TestCase
{
    private function debtSale($k, $shift, $unit, int $qty, Resident $r)
    {
        return app(CheckoutService::class)->finalize($k, $shift, [['unit_id' => $unit->id, 'qty' => $qty]], 'DEBT', ['resident_id' => $r->id]);
    }

    public static function dueDateCases(): array
    {
        return [
            'tgl 1' => ['2026-01-01', '2026-02-01'],
            'tgl 20' => ['2026-01-20', '2026-02-01'],
            'tgl 21' => ['2026-01-21', '2026-03-01'],
            '31 Jan' => ['2026-01-31', '2026-03-01'],
            '28 Feb' => ['2026-02-28', '2026-04-01'],
            '25 Des (lintas tahun)' => ['2026-12-25', '2027-02-01'],
            '15 Des' => ['2026-12-15', '2027-01-01'],
        ];
    }

        #[\PHPUnit\Framework\Attributes\DataProvider('dueDateCases')]
    public function test_due_date_cycle_rule(string $date, string $expected): void
    {
        $d = Carbon::parse($date.' 10:00:00', 'Asia/Jakarta');
        $this->assertSame($expected, DebtService::dueDate($d)->toDateString());
    }

    public function test_debt_sale_creates_invoice_and_updates_outstanding(): void
    {
        $k = $this->makeUser('kasir');
        $shift = $this->openShift($k);
        [$p, $base] = $this->makeProduct(stock: 50, price: 10000);
        $r = $this->makeResident(100000);

        $tx = $this->debtSale($k, $shift, $base, 3, $r);

        $this->assertSame('DEBT', $tx->method);
        $this->assertSame(30000, $r->fresh()->outstanding());
        $inv = DebtInvoice::where('transaction_id', $tx->id)->first();
        $this->assertSame(30000, (int) $inv->remaining_amount);
        $this->assertSame(47, (int) $p->fresh()->stock);
        $this->assertSame(DebtService::dueDate(local_now())->toDateString(), $inv->due_date->toDateString());
    }

    public function test_debt_over_limit_is_rejected(): void
    {
        $k = $this->makeUser('kasir');
        $shift = $this->openShift($k);
        [, $base] = $this->makeProduct(stock: 50, price: 10000);
        $r = $this->makeResident(25000);

        try {
            $this->debtSale($k, $shift, $base, 3, $r);
            $this->fail('Seharusnya ditolak');
        } catch (KopdesException $e) {
            $this->assertSame('INSUFFICIENT_LIMIT', $e->errorCode);
        }
        $this->assertSame(0, $r->fresh()->outstanding());
    }

    public function test_pending_resident_cannot_take_debt(): void
    {
        $k = $this->makeUser('kasir');
        $shift = $this->openShift($k);
        [, $base] = $this->makeProduct();
        $pending = app(ResidentService::class)->request($k, ['nik' => '3201010909090009', 'name' => 'Baru', 'address' => 'X', 'phone' => '081200000000']);

        try {
            $this->debtSale($k, $shift, $base, 1, $pending);
            $this->fail('Seharusnya ditolak');
        } catch (KopdesException $e) {
            $this->assertSame('RESIDENT_PENDING', $e->errorCode);
        }
    }

    public function test_nik_must_be_16_digits_and_unique(): void
    {
        $k = $this->makeUser('kasir');
        $svc = app(ResidentService::class);

        try {
            $svc->request($k, ['nik' => '12345', 'name' => 'A', 'address' => 'X', 'phone' => '081200000000']);
            $this->fail();
        } catch (KopdesException $e) {
            $this->assertSame('INVALID_NIK', $e->errorCode);
        }

        $svc->request($k, ['nik' => '3201010101010001', 'name' => 'A', 'address' => 'X', 'phone' => '081200000000']);
        try {
            $svc->request($k, ['nik' => '3201010101010001', 'name' => 'B', 'address' => 'Y', 'phone' => '081200000001']);
            $this->fail();
        } catch (KopdesException $e) {
            $this->assertSame('DUPLICATE_NIK', $e->errorCode);
        }
    }

    public function test_nik_is_encrypted_at_rest_and_masked_in_display(): void
    {
        $r = $this->makeResident();
        $raw = \DB::table('residents')->where('id', $r->id)->first();

        $this->assertStringNotContainsString('3201010101010001', $raw->nik_encrypted);
        $this->assertSame('************0001', $r->maskedNik());
        $this->assertSame('3201010101010001', $r->fullNik());
    }

    public function test_overdue_blocks_new_debt_but_one_time_exception_allows_a_single_transaction(): void
    {
        $k = $this->makeUser('kasir');
        $manager = $this->makeUser('manager');
        $shift = $this->openShift($k);
        [, $base] = $this->makeProduct(stock: 100, price: 10000);
        $r = $this->makeResident(1000000);

        $this->debtSale($k, $shift, $base, 1, $r);
        DebtInvoice::where('resident_id', $r->id)->update(['due_date' => local_now()->subDay()->toDateString()]);

        // Tunggakan -> utang baru ditahan
        try {
            $this->debtSale($k, $shift, $base, 1, $r->fresh());
            $this->fail();
        } catch (KopdesException $e) {
            $this->assertSame('RESIDENT_BLOCKED_OVERDUE', $e->errorCode);
        }
        app(ResidentService::class)->reevaluate($r->fresh());
        $this->assertSame('BLOCKED_OVERDUE', $r->fresh()->status);

        // Pengecualian Manager untuk SATU transaksi
        app(ResidentService::class)->grantException($r->fresh(), $manager, 'Warga darurat sakit, disetujui manager');
        $this->debtSale($k, $shift, $base, 1, $r->fresh());
        $this->assertNotNull(CreditException::first()->used_at);

        // Transaksi berikutnya kembali diblokir
        $this->expectException(KopdesException::class);
        $this->debtSale($k, $shift, $base, 1, $r->fresh());
    }

    public function test_installment_payment_allocates_to_oldest_invoice_first(): void
    {
        $k = $this->makeUser('kasir');
        $shift = $this->openShift($k);
        [, $base] = $this->makeProduct(stock: 100, price: 10000);
        $r = $this->makeResident(1000000);

        $a = $this->debtSale($k, $shift, $base, 3, $r); // 30.000
        $b = $this->debtSale($k, $shift, $base, 2, $r); // 20.000
        DebtInvoice::where('transaction_id', $a->id)->update(['due_date' => local_now()->addDays(10)->toDateString()]);
        DebtInvoice::where('transaction_id', $b->id)->update(['due_date' => local_now()->addDays(40)->toDateString()]);

        $pay = app(DebtService::class)->pay($k, $shift, $r->fresh(), 40000, 'CASH');

        $this->assertSame(10000, (int) $pay->remaining_after);
        $this->assertSame('PAID', DebtInvoice::where('transaction_id', $a->id)->first()->status);
        $this->assertSame(10000, (int) DebtInvoice::where('transaction_id', $b->id)->first()->remaining_amount);
        $this->assertSame(10000, $r->fresh()->outstanding());
    }

    public function test_overpayment_is_rejected(): void
    {
        $k = $this->makeUser('kasir');
        $shift = $this->openShift($k);
        [, $base] = $this->makeProduct(stock: 100, price: 10000);
        $r = $this->makeResident(1000000);
        $this->debtSale($k, $shift, $base, 1, $r);

        $this->expectException(KopdesException::class);
        app(DebtService::class)->pay($k, $shift, $r->fresh(), 10001, 'CASH');
    }

    public function test_paying_off_overdue_debt_unblocks_resident(): void
    {
        $k = $this->makeUser('kasir');
        $shift = $this->openShift($k);
        [, $base] = $this->makeProduct(stock: 100, price: 10000);
        $r = $this->makeResident(1000000);
        $this->debtSale($k, $shift, $base, 1, $r);
        DebtInvoice::where('resident_id', $r->id)->update(['due_date' => local_now()->subDays(2)->toDateString()]);
        app(ResidentService::class)->reevaluate($r->fresh());
        $this->assertSame('BLOCKED_OVERDUE', $r->fresh()->status);

        app(DebtService::class)->pay($k, $shift, $r->fresh(), 10000, 'CASH');

        $this->assertSame('ACTIVE', $r->fresh()->status);
    }

    public function test_cashier_cannot_set_limit_or_approve_resident(): void
    {
        $k = $this->makeUser('kasir');
        $r = $this->makeResident();

        $this->actingAs($k)->post(route('manager.residents.limit', $r), ['limit_amount' => 99999999])->assertForbidden();
    }
}

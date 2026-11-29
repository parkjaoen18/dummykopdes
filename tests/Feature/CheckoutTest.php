<?php

namespace Tests\Feature;

use App\Exceptions\KopdesException;
use App\Models\Transaction;
use App\Services\CheckoutService;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    private function sell($cashier, $shift, array $items, string $method = 'CASH', array $opts = [])
    {
        return app(CheckoutService::class)->finalize($cashier, $shift, $items, $method, $opts);
    }

    public function test_cash_sale_reduces_stock_and_computes_change(): void
    {
        $k = $this->makeUser('kasir');
        $shift = $this->openShift($k);
        [$p, $base] = $this->makeProduct(stock: 10, price: 3000);

        $tx = $this->sell($k, $shift, [['unit_id' => $base->id, 'qty' => 3]], 'CASH', ['received' => 10000]);

        $this->assertSame(9000, (int) $tx->total_amount);
        $this->assertSame(1000, (int) $tx->change_amount);
        $this->assertSame(7, (int) $p->fresh()->stock);
        $this->assertMatchesRegularExpression('/^KOP\d{6}-\d{4}$/', $tx->receipt_number);
    }

    public function test_insufficient_cash_is_rejected_and_stock_untouched(): void
    {
        $k = $this->makeUser('kasir');
        $shift = $this->openShift($k);
        [$p, $base] = $this->makeProduct(stock: 10, price: 3000);

        try {
            $this->sell($k, $shift, [['unit_id' => $base->id, 'qty' => 2]], 'CASH', ['received' => 5000]);
            $this->fail('Seharusnya ditolak');
        } catch (KopdesException $e) {
            $this->assertSame('INSUFFICIENT_CASH', $e->errorCode);
        }
        $this->assertSame(10, (int) $p->fresh()->stock);
        $this->assertSame(0, Transaction::count());
    }

    public function test_insufficient_stock_is_rejected(): void
    {
        $k = $this->makeUser('kasir');
        $shift = $this->openShift($k);
        [$p, $base] = $this->makeProduct(stock: 2);

        $this->expectException(KopdesException::class);
        $this->sell($k, $shift, [['unit_id' => $base->id, 'qty' => 3]], 'CASH', ['received' => 100000]);
    }

    public function test_multi_unit_conversion_deducts_base_stock(): void
    {
        $k = $this->makeUser('kasir');
        $shift = $this->openShift($k);
        [$p, $base, $dus] = $this->makeProduct(stock: 100, price: 3000);

        // 1 dus (40) + 5 bungkus = 45 satuan dasar
        $this->sell($k, $shift, [['unit_id' => $dus->id, 'qty' => 1], ['unit_id' => $base->id, 'qty' => 5]], 'CASH', ['received' => 1000000]);

        $this->assertSame(55, (int) $p->fresh()->stock);
    }

    public function test_combined_units_of_same_product_cannot_exceed_stock(): void
    {
        $k = $this->makeUser('kasir');
        $shift = $this->openShift($k);
        [$p, $base, $dus] = $this->makeProduct(stock: 45);

        try { // 1 dus (40) + 6 bungkus = 46 > 45
            $this->sell($k, $shift, [['unit_id' => $dus->id, 'qty' => 1], ['unit_id' => $base->id, 'qty' => 6]], 'CASH', ['received' => 1000000]);
            $this->fail('Seharusnya ditolak');
        } catch (KopdesException $e) {
            $this->assertSame('INSUFFICIENT_STOCK', $e->errorCode);
        }
        $this->assertSame(45, (int) $p->fresh()->stock);
    }

    public function test_transaction_snapshots_price_so_later_price_change_does_not_affect_it(): void
    {
        $k = $this->makeUser('kasir');
        $shift = $this->openShift($k);
        [$p, $base] = $this->makeProduct(stock: 10, price: 3000, hpp: 2000);

        $tx = $this->sell($k, $shift, [['unit_id' => $base->id, 'qty' => 2]], 'CASH', ['received' => 6000]);
        $base->update(['sell_price' => 9999]);

        $item = $tx->fresh()->items->first();
        $this->assertSame(3000, (int) $item->sell_price);
        $this->assertSame(2000, (int) $item->hpp_snapshot);
    }

    public function test_http_cash_checkout_is_idempotent_with_same_key(): void
    {
        $k = $this->makeUser('kasir');
        $this->openShift($k);
        [$p, $base] = $this->makeProduct(stock: 10, price: 3000);
        $payload = ['items' => [['unit_id' => $base->id, 'qty' => 2]], 'received' => 10000];
        $h = ['Idempotency-Key' => 'key-abcdef-123456'];

        $r1 = $this->actingAs($k)->postJson('/api/v1/checkout/cash', $payload, $h)->assertOk();
        $r2 = $this->actingAs($k)->postJson('/api/v1/checkout/cash', $payload, $h)->assertOk();

        $this->assertSame($r1->json('receipt_number'), $r2->json('receipt_number'));
        $this->assertSame(1, Transaction::count());
        $this->assertSame(8, (int) $p->fresh()->stock); // dipotong sekali
    }

    public function test_http_checkout_requires_idempotency_key(): void
    {
        $k = $this->makeUser('kasir');
        $this->openShift($k);
        [, $base] = $this->makeProduct();

        $this->actingAs($k)->postJson('/api/v1/checkout/cash', ['items' => [['unit_id' => $base->id, 'qty' => 1]], 'received' => 5000])
            ->assertStatus(400)->assertJsonPath('code', 'IDEMPOTENCY_KEY_REQUIRED');
    }

    public function test_checkout_without_active_shift_is_blocked(): void
    {
        $k = $this->makeUser('kasir');
        [, $base] = $this->makeProduct();

        $this->actingAs($k)->postJson('/api/v1/checkout/cash', ['items' => [['unit_id' => $base->id, 'qty' => 1]], 'received' => 5000], ['Idempotency-Key' => 'abcdefgh-1'])
            ->assertStatus(409)->assertJsonPath('code', 'SHIFT_NOT_ACTIVE');
    }

    public function test_fractional_or_zero_quantity_is_rejected(): void
    {
        $k = $this->makeUser('kasir');
        $this->openShift($k);
        [, $base] = $this->makeProduct();

        $this->actingAs($k)->postJson('/api/v1/checkout/cash', ['items' => [['unit_id' => $base->id, 'qty' => 0]], 'received' => 5000], ['Idempotency-Key' => 'abcdefgh-2'])
            ->assertStatus(422);
        $this->actingAs($k)->postJson('/api/v1/checkout/cash', ['items' => [['unit_id' => $base->id, 'qty' => 1.5]], 'received' => 5000], ['Idempotency-Key' => 'abcdefgh-3'])
            ->assertStatus(422);
    }

    public function test_pos_product_search_never_exposes_hpp(): void
    {
        $k = $this->makeUser('kasir');
        $this->makeProduct(hpp: 1234);

        $res = $this->actingAs($k)->getJson('/api/v1/products/search?q=Mie')->assertOk();
        $this->assertStringNotContainsString('hpp', strtolower($res->getContent()));
        $this->assertStringNotContainsString('1234', $res->getContent());
    }

    public function test_barcode_lookup_returns_matching_unit(): void
    {
        $k = $this->makeUser('kasir');
        [, $base, $dus] = $this->makeProduct();

        $this->actingAs($k)->getJson('/api/v1/products/barcode/'.$dus->barcode)->assertOk()->assertJsonPath('unit_id', $dus->id);
        $this->actingAs($k)->getJson('/api/v1/products/barcode/UNKNOWN999')->assertStatus(404);
    }
}

<?php

namespace Tests\Feature;

use App\Adapters\Payment\MockPaymentAdapter;
use App\Models\Transaction;
use App\Services\PaymentService;
use Tests\TestCase;

class QrisTest extends TestCase
{
    public function test_qris_not_paid_until_provider_reports_success(): void
    {
        $k = $this->makeUser('kasir');
        $shift = $this->openShift($k);
        [$p, $base] = $this->makeProduct(stock: 10, price: 5000);
        $svc = app(PaymentService::class);

        $pay = $svc->createForSale($k, $shift, [['unit_id' => $base->id, 'qty' => 2]], 'qris-key-0001');
        $this->assertSame('PENDING', $pay->status);
        $this->assertSame(10, (int) $p->fresh()->stock);
        $this->assertSame(0, Transaction::count());

        app(MockPaymentAdapter::class)->setStatus($pay->provider_charge_id, 'SUCCEEDED');
        $pay = $svc->refresh($pay->fresh());

        $this->assertSame('SUCCEEDED', $pay->status);
        $this->assertSame(1, Transaction::count());
        $this->assertSame(8, (int) $p->fresh()->stock);
    }

    public function test_repeated_refresh_finalizes_only_once(): void
    {
        $k = $this->makeUser('kasir');
        $shift = $this->openShift($k);
        [$p, $base] = $this->makeProduct(stock: 10, price: 5000);
        $svc = app(PaymentService::class);
        $pay = $svc->createForSale($k, $shift, [['unit_id' => $base->id, 'qty' => 1]], 'qris-key-0002');
        app(MockPaymentAdapter::class)->setStatus($pay->provider_charge_id, 'SUCCEEDED');

        $svc->refresh($pay->fresh());
        $svc->refresh($pay->fresh());

        $this->assertSame(1, Transaction::count());
        $this->assertSame(9, (int) $p->fresh()->stock);
    }

    public function test_expired_or_failed_qris_creates_no_transaction(): void
    {
        $k = $this->makeUser('kasir');
        $shift = $this->openShift($k);
        [$p, $base] = $this->makeProduct(stock: 10);
        $svc = app(PaymentService::class);
        $pay = $svc->createForSale($k, $shift, [['unit_id' => $base->id, 'qty' => 1]], 'qris-key-0003');
        app(MockPaymentAdapter::class)->setStatus($pay->provider_charge_id, 'EXPIRED');

        $this->assertSame('EXPIRED', $svc->refresh($pay->fresh())->status);
        $this->assertSame(0, Transaction::count());
        $this->assertSame(10, (int) $p->fresh()->stock);
    }

    public function test_same_idempotency_key_returns_same_charge(): void
    {
        $k = $this->makeUser('kasir');
        $shift = $this->openShift($k);
        [, $base] = $this->makeProduct();
        $svc = app(PaymentService::class);
        $items = [['unit_id' => $base->id, 'qty' => 1]];

        $a = $svc->createForSale($k, $shift, $items, 'qris-key-0004');
        $b = $svc->createForSale($k, $shift, $items, 'qris-key-0004');

        $this->assertSame($a->provider_charge_id, $b->provider_charge_id);
    }

    public function test_webhook_with_invalid_signature_is_rejected(): void
    {
        $body = json_encode(['charge_id' => 'X', 'status' => 'SUCCEEDED']);

        $this->call('POST', route('webhook.payment'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SIGNATURE' => 'salah'], $body)
            ->assertStatus(401);
    }

    public function test_webhook_with_valid_signature_for_unknown_charge_is_harmless(): void
    {
        $body = json_encode(['charge_id' => 'TIDAK-ADA', 'status' => 'SUCCEEDED']);
        $sig = hash_hmac('sha256', $body, (string) config('kopdes.webhook_secret'));

        $this->call('POST', route('webhook.payment'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SIGNATURE' => $sig], $body)
            ->assertSuccessful();
        $this->assertSame(0, Transaction::count());
    }
}

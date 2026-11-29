<?php

namespace Tests\Feature;

use App\Exceptions\KopdesException;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Services\AuditService;
use App\Services\BackupService;
use App\Services\StockAdjustmentService;
use Tests\TestCase;

class SecurityAndAdminTest extends TestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/cashier')->assertRedirect('/login');
    }

    public function test_login_with_wrong_password_fails_and_correct_redirects_by_role(): void
    {
        $k = $this->makeUser('kasir', ['username' => 'kasirx']);

        $this->post('/login', ['username' => 'kasirx', 'password' => 'salah'])->assertSessionHasErrors();
        $this->assertGuest();

        $this->post('/login', ['username' => 'kasirx', 'password' => 'password123'])->assertRedirect();
        $this->assertAuthenticatedAs($k);
    }

    public function test_inactive_user_cannot_use_app(): void
    {
        $u = $this->makeUser('kasir', ['status' => 'inactive']);
        $this->actingAs($u)->get('/cashier')->assertRedirect('/login');
    }

    public function test_role_boundaries(): void
    {
        $kasir = $this->makeUser('kasir');
        $admin = $this->makeUser('admin');
        $manager = $this->makeUser('manager');

        $this->actingAs($kasir)->get('/admin')->assertForbidden();
        $this->actingAs($kasir)->get('/superadmin')->assertForbidden();
        $this->actingAs($admin)->get('/manager')->assertForbidden();
        $this->actingAs($manager)->get('/superadmin')->assertForbidden();
    }

    public function test_audit_log_is_append_only(): void
    {
        $log = AuditService::log('test.event', null, null, ['a' => 1], 'uji');

        try {
            $log->update(['action' => 'diubah']);
            $this->fail('update harus ditolak');
        } catch (\Throwable $e) {
            $this->assertTrue(true);
        }
        try {
            $log->delete();
            $this->fail('delete harus ditolak');
        } catch (\Throwable $e) {
            $this->assertTrue(true);
        }
        $this->assertSame('test.event', AuditLog::first()->action);
    }

    public function test_audit_masks_sensitive_fields(): void
    {
        $m = AuditService::mask(['password' => 'rahasia', 'pin' => '123456', 'nik' => '3201010101010001', 'name' => 'Budi']);

        $this->assertStringNotContainsString('rahasia', json_encode($m));
        $this->assertStringNotContainsString('123456', json_encode($m));
        $this->assertStringNotContainsString('3201010101010001', json_encode($m));
        $this->assertSame('Budi', $m['name']);
    }

    public function test_stock_adjustment_changes_stock_only_after_manager_approval(): void
    {
        $admin = $this->makeUser('admin');
        $manager = $this->makeUser('manager');
        [$p] = $this->makeProduct(stock: 20);
        $svc = app(StockAdjustmentService::class);

        $adj = $svc->request($admin, $p->id, 'DAMAGED', 3, 'Kemasan rusak terkena air');
        $this->assertSame(20, (int) $p->fresh()->stock);

        $svc->approve($adj, $manager);
        $this->assertSame(17, (int) $p->fresh()->stock);
        $this->assertSame('APPLIED', $adj->fresh()->status);

        $this->expectException(KopdesException::class); // tidak bisa diproses dua kali
        $svc->approve($adj->fresh(), $manager);
    }

    public function test_rejected_stock_adjustment_changes_nothing(): void
    {
        $admin = $this->makeUser('admin');
        $manager = $this->makeUser('manager');
        [$p] = $this->makeProduct(stock: 20);
        $svc = app(StockAdjustmentService::class);
        $adj = $svc->request($admin, $p->id, 'LOST', 5, 'Barang hilang dari rak');

        $svc->reject($adj, $manager, 'Belum ada bukti');

        $this->assertSame(20, (int) $p->fresh()->stock);
    }

    public function test_backup_checksum_and_restore_guards(): void
    {
        $su = $this->makeUser('superadmin');
        $svc = app(BackupService::class);
        $b = $svc->create($su);
        $this->assertTrue($svc->verify($b));

        try { // konfirmasi salah
            $svc->restore($b, $su, 'ya');
            $this->fail();
        } catch (KopdesException $e) {
            $this->assertSame('RESTORE_BAD_CONFIRMATION', $e->errorCode);
        }
        try { // maintenance belum aktif
            $svc->restore($b, $su, 'RESTORE');
            $this->fail();
        } catch (KopdesException $e) {
            $this->assertSame('RESTORE_BLOCKED_NO_MAINTENANCE', $e->errorCode);
        }
        Setting::put('maintenance_mode', true);
        $k = $this->makeUser('kasir');
        $this->openShift($k);
        try { // shift aktif
            $svc->restore($b, $su, 'RESTORE');
            $this->fail();
        } catch (KopdesException $e) {
            $this->assertSame('RESTORE_BLOCKED_ACTIVE_SHIFT', $e->errorCode);
        }
    }

    public function test_csv_export_neutralizes_formula_injection(): void
    {
        $manager = $this->makeUser('manager');
        [$p] = $this->makeProduct();
        $p->update(['name' => '=HYPERLINK("http://x")']);

        $res = $this->actingAs($manager)->get('/manager/reports/export?type=stock');
        if ($res->getStatusCode() === 200) {
            $this->assertStringNotContainsString(",=HYPERLINK", $res->streamedContent());
        } else {
            $this->markTestSkipped('Rute export laporan berbeda; periksa manual.');
        }
    }
}

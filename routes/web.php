<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Cashier;
use App\Http\Controllers\Manager;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\Superadmin;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route(auth()->user()->homeRoute()) : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active', 'maintenance'])->group(function () {

    Route::get('/session/ping', fn () => response()->noContent())->name('session.ping');

    // ---------- Struk (lihat izin di controller) ----------
    Route::get('/receipts/transaction/{transaction}', [ReceiptController::class, 'transaction'])->name('receipt.transaction');
    Route::get('/receipts/debt/{debtPayment}', [ReceiptController::class, 'debt'])->name('receipt.debt');

    // ---------- Kasir ----------
    Route::prefix('cashier')->middleware('can:pos.access')->group(function () {
        Route::get('/', [Cashier\HomeController::class, 'index'])->name('cashier.home');
        Route::get('/pos', [Cashier\PosController::class, 'index'])->name('cashier.pos');
        Route::get('/debt-payment', [Cashier\DebtPaymentController::class, 'index'])->name('cashier.debt');
        Route::get('/shift', [Cashier\ShiftController::class, 'index'])->name('cashier.shift');
        Route::post('/shift/open', [Cashier\ShiftController::class, 'open'])->name('cashier.shift.open');
        Route::post('/shift/close', [Cashier\ShiftController::class, 'close'])->name('cashier.shift.close');
        Route::get('/void-request', [Cashier\VoidController::class, 'index'])->name('cashier.void');
        Route::post('/void-request', [Cashier\VoidController::class, 'store'])->name('cashier.void.store');
        Route::post('/void-request/{voidRequest}/pin', [Cashier\VoidController::class, 'pin'])->name('cashier.void.pin');
        Route::post('/void-request/{voidRequest}/cancel', [Cashier\VoidController::class, 'cancel'])->name('cashier.void.cancel');
        Route::get('/resident-request', [Cashier\ResidentRequestController::class, 'index'])->name('cashier.resident');
        Route::post('/resident-request', [Cashier\ResidentRequestController::class, 'store'])->name('cashier.resident.store');
    });

    // Endpoint JSON internal (session + CSRF). Dipakai POS & pembayaran utang.
    Route::prefix('api/v1')->middleware('can:pos.access')->group(function () {
        Route::get('/products/search', [Cashier\PosApiController::class, 'search'])->name('api.products.search');
        Route::get('/products/barcode/{code}', [Cashier\PosApiController::class, 'barcode'])->name('api.products.barcode');
        Route::post('/cart/validate', [Cashier\PosApiController::class, 'validateCart'])->name('api.cart.validate');
        Route::get('/residents/search', [Cashier\PosApiController::class, 'residents'])->name('api.residents.search');
        Route::get('/residents/{resident}/summary', [Cashier\PosApiController::class, 'residentSummary'])->name('api.residents.summary');

        Route::middleware('shift.active')->group(function () {
            Route::post('/checkout/cash', [Cashier\CheckoutController::class, 'cash'])->name('api.checkout.cash');
            Route::post('/checkout/debt', [Cashier\CheckoutController::class, 'debt'])->name('api.checkout.debt');
            Route::post('/checkout/qris/create', [Cashier\CheckoutController::class, 'qrisCreate'])->name('api.checkout.qris');
            Route::post('/debt-payments', [Cashier\CheckoutController::class, 'debtPay'])->name('api.debt.pay');
        });
        Route::get('/payments/{payment}/status', [Cashier\CheckoutController::class, 'paymentStatus'])->name('api.payments.status');
        Route::post('/payments/{payment}/simulate', [Cashier\CheckoutController::class, 'simulate'])->name('api.payments.simulate');
    });

    // ---------- Admin / Gudang ----------
    Route::prefix('admin')->group(function () {
        Route::get('/', [Admin\HomeController::class, 'index'])->middleware('can:product.view_hpp')->name('admin.home');

        Route::middleware('can:product.manage')->group(function () {
            Route::get('/products', [Admin\ProductController::class, 'index'])->name('admin.products.index');
            Route::get('/products/create', [Admin\ProductController::class, 'create'])->name('admin.products.create');
            Route::post('/products', [Admin\ProductController::class, 'store'])->name('admin.products.store');
            Route::get('/products/{product}', [Admin\ProductController::class, 'edit'])->name('admin.products.edit');
            Route::put('/products/{product}', [Admin\ProductController::class, 'update'])->name('admin.products.update');
            Route::get('/categories', [Admin\CategoryController::class, 'index'])->name('admin.categories.index');
            Route::post('/categories', [Admin\CategoryController::class, 'store'])->name('admin.categories.store');
            Route::put('/categories/{category}', [Admin\CategoryController::class, 'update'])->name('admin.categories.update');
        });
        Route::middleware('can:purchase.manage')->group(function () {
            Route::get('/purchases', [Admin\PurchaseController::class, 'index'])->name('admin.purchases.index');
            Route::get('/purchases/create', [Admin\PurchaseController::class, 'create'])->name('admin.purchases.create');
            Route::post('/purchases', [Admin\PurchaseController::class, 'store'])->name('admin.purchases.store');
        });
        Route::middleware('can:stock.adjust_request')->group(function () {
            Route::get('/stock-adjustments', [Admin\AdjustmentController::class, 'index'])->name('admin.adjustments.index');
            Route::post('/stock-adjustments', [Admin\AdjustmentController::class, 'store'])->name('admin.adjustments.store');
        });
    });

    // ---------- Manager ----------
    Route::prefix('manager')->group(function () {
        Route::get('/', [Manager\HomeController::class, 'index'])->middleware('can:report.view_sales')->name('manager.home');

        Route::get('/approvals', [Manager\ApprovalController::class, 'index'])->middleware('can:void.approve')->name('manager.approvals');
        Route::post('/approvals/void/{voidRequest}/approve', [Manager\ApprovalController::class, 'voidApprove'])->middleware('can:void.approve')->name('manager.void.approve');
        Route::post('/approvals/void/{voidRequest}/reject', [Manager\ApprovalController::class, 'voidReject'])->middleware('can:void.approve')->name('manager.void.reject');
        Route::post('/approvals/stock/{adjustment}/approve', [Manager\ApprovalController::class, 'stockApprove'])->middleware('can:stock.adjust_approve')->name('manager.adjust.approve');
        Route::post('/approvals/stock/{adjustment}/reject', [Manager\ApprovalController::class, 'stockReject'])->middleware('can:stock.adjust_approve')->name('manager.adjust.reject');
        Route::post('/approvals/resident/{resident}/approve', [Manager\ApprovalController::class, 'residentApprove'])->middleware('can:resident.approve')->name('manager.resident.approve');
        Route::post('/approvals/resident/{resident}/reject', [Manager\ApprovalController::class, 'residentReject'])->middleware('can:resident.approve')->name('manager.resident.reject');
        Route::post('/approvals/settlement/{transaction}/resolve', [Manager\ApprovalController::class, 'settlementResolve'])->middleware('can:void.approve')->name('manager.settlement.resolve');

        Route::middleware('can:debt.view_all')->group(function () {
            Route::get('/residents', [Manager\ResidentController::class, 'index'])->name('manager.residents');
            Route::get('/residents/{resident}', [Manager\ResidentController::class, 'show'])->name('manager.residents.show');
        });
        Route::post('/residents/{resident}/limit', [Manager\ResidentController::class, 'limit'])->middleware('can:resident.set_limit')->name('manager.residents.limit');
        Route::post('/residents/{resident}/exception', [Manager\ResidentController::class, 'exception'])->middleware('can:resident.credit_exception')->name('manager.residents.exception');
        Route::post('/residents/{resident}/reveal-nik', [Manager\ResidentController::class, 'revealNik'])->middleware('can:resident.view_full_nik')->name('manager.residents.nik');
        Route::post('/residents/{resident}/wa', [Manager\ResidentController::class, 'wa'])->middleware('can:wa.manage_schedule')->name('manager.residents.wa');

        Route::get('/reminders', [Manager\ReminderController::class, 'index'])->middleware('can:wa.view_operational')->name('manager.reminders');
        Route::post('/reminders/settings', [Manager\ReminderController::class, 'settings'])->middleware('can:wa.manage_schedule')->name('manager.reminders.settings');
        Route::post('/reminders/{reminder}/resend', [Manager\ReminderController::class, 'resend'])->middleware('can:wa.manage_schedule')->name('manager.reminders.resend');

        Route::get('/reports', [Manager\ReportController::class, 'index'])->middleware('can:report.view_sales')->name('manager.reports');
        Route::get('/reports/export', [Manager\ReportController::class, 'export'])->middleware('can:report.export')->name('manager.reports.export');
        Route::get('/shifts', [Manager\ShiftController::class, 'index'])->middleware('can:shift.view_all')->name('manager.shifts');
        Route::get('/transactions', [Manager\TransactionController::class, 'index'])->middleware('can:transaction.view_all')->name('manager.transactions');
        Route::get('/audit', [Superadmin\AuditController::class, 'index'])->middleware('can:audit.view_operational')->name('manager.audit');
    });

    // ---------- Laporan stok untuk Admin (terbatas) ----------
    Route::get('/admin/reports/stock', [Manager\ReportController::class, 'stock'])->middleware('can:report.view_stock')->name('admin.reports.stock');

    // ---------- Superadmin ----------
    Route::prefix('superadmin')->group(function () {
        Route::get('/', [Superadmin\HomeController::class, 'index'])->middleware('can:settings.manage_system')->name('superadmin.home');

        Route::middleware('can:user.manage')->group(function () {
            Route::get('/users', [Superadmin\UserController::class, 'index'])->name('superadmin.users');
            Route::post('/users', [Superadmin\UserController::class, 'store'])->name('superadmin.users.store');
            Route::put('/users/{user}', [Superadmin\UserController::class, 'update'])->name('superadmin.users.update');
            Route::post('/users/{user}/password', [Superadmin\UserController::class, 'password'])->name('superadmin.users.password');
            Route::post('/users/{user}/pin', [Superadmin\UserController::class, 'pin'])->name('superadmin.users.pin');
        });
        Route::middleware('can:settings.manage_system')->group(function () {
            Route::get('/settings', [Superadmin\SettingController::class, 'index'])->name('superadmin.settings');
            Route::post('/settings', [Superadmin\SettingController::class, 'update'])->name('superadmin.settings.update');
        });
        Route::middleware('can:wa.manage_provider')->group(function () {
            Route::get('/integrations', [Superadmin\IntegrationController::class, 'index'])->name('superadmin.integrations');
            Route::post('/integrations/template', [Superadmin\IntegrationController::class, 'template'])->name('superadmin.integrations.template');
        });
        Route::get('/audit', [Superadmin\AuditController::class, 'index'])->middleware('can:audit.view_full')->name('superadmin.audit');
        Route::middleware('can:backup.manage')->group(function () {
            Route::get('/backup', [Superadmin\BackupController::class, 'index'])->name('superadmin.backup');
            Route::post('/backup', [Superadmin\BackupController::class, 'create'])->name('superadmin.backup.create');
            Route::get('/backup/{backup}/download', [Superadmin\BackupController::class, 'download'])->name('superadmin.backup.download');
            Route::post('/backup/maintenance', [Superadmin\BackupController::class, 'maintenance'])->name('superadmin.backup.maintenance');
        });
        Route::post('/backup/{backup}/restore', [Superadmin\BackupController::class, 'restore'])->middleware('can:restore.manage')->name('superadmin.backup.restore');
    });
});

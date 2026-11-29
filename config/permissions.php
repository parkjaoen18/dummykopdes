<?php

/*
 * Permission matrix final v1 (design.md bagian 4.2).
 * Sumber kebenaran RBAC. Backend memeriksa lewat Gate (AppServiceProvider),
 * UI hanya menyembunyikan menu.
 * Role: kasir, admin, manager, superadmin.
 * Catatan "Terbatas": product.view (kasir) = hanya untuk POS; report.export (admin) = hanya laporan stok.
 */
return [
    'pos.access' => ['kasir'],
    'pos.sell' => ['kasir'],
    'shift.open_own' => ['kasir'],
    'shift.close_own' => ['kasir'],
    'shift.view_all' => ['manager', 'superadmin'],
    'transaction.view_own' => ['kasir', 'manager', 'superadmin'],
    'transaction.view_all' => ['manager', 'superadmin'],
    'transaction.reprint' => ['kasir', 'manager', 'superadmin'],
    'void.request' => ['kasir'],
    'void.approve' => ['manager', 'superadmin'],
    'resident.create_request' => ['kasir'],
    'resident.approve' => ['manager', 'superadmin'],
    'resident.view_masked' => ['kasir', 'manager', 'superadmin'],
    'resident.view_full_nik' => ['manager', 'superadmin'],
    'resident.set_limit' => ['manager', 'superadmin'],
    'resident.credit_exception' => ['manager', 'superadmin'],
    'debt.pay' => ['kasir'],
    'debt.view_all' => ['manager', 'superadmin'],
    'product.view' => ['kasir', 'admin', 'manager', 'superadmin'],
    'product.manage' => ['admin', 'superadmin'],
    'product.view_hpp' => ['admin', 'manager', 'superadmin'],
    'product.edit_price' => ['admin', 'superadmin'],
    'purchase.manage' => ['admin', 'superadmin'],
    'stock.adjust_request' => ['admin', 'superadmin'],
    'stock.adjust_approve' => ['manager', 'superadmin'],
    'report.view_sales' => ['manager', 'superadmin'],
    'report.view_stock' => ['admin', 'manager', 'superadmin'],
    'report.view_profit' => ['manager', 'superadmin'],
    'report.export' => ['admin', 'manager', 'superadmin'],
    'wa.view_operational' => ['manager', 'superadmin'],
    'wa.manage_schedule' => ['manager', 'superadmin'],
    'wa.manage_provider' => ['superadmin'],
    'user.manage' => ['superadmin'],
    'settings.manage_operational' => ['manager', 'superadmin'],
    'settings.manage_system' => ['superadmin'],
    'audit.view_operational' => ['manager', 'superadmin'],
    'audit.view_full' => ['superadmin'],
    'backup.manage' => ['superadmin'],
    'restore.manage' => ['superadmin'],
];

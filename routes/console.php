<?php

use App\Services\BackupService;
use App\Services\PaymentService;
use App\Services\ResidentService;
use App\Services\StockAdjustmentService;
use App\Services\VoidService;
use App\Services\WaReminderService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Perintah manual (juga dijalankan Scheduler). Jalankan scheduler: `php artisan schedule:work` atau cron `* * * * * php artisan schedule:run`.
Artisan::command('kopdes:wa-schedule', fn () => $this->info('Jadwal baru: '.app(WaReminderService::class)->schedule()))
    ->purpose('Buat jadwal pengingat WA H-3 / H+1');
Artisan::command('kopdes:wa-dispatch', fn () => $this->info('Terkirim: '.app(WaReminderService::class)->dispatchDue()))
    ->purpose('Kirim pengingat WA yang jatuh jadwal (dalam jam kirim)');
Artisan::command('kopdes:expire-requests', function () {
    $this->info('Void kedaluwarsa: '.app(VoidService::class)->expireDue());
    $this->info('Penyesuaian kedaluwarsa: '.app(StockAdjustmentService::class)->expireDue());
})->purpose('Kedaluwarsakan request void/penyesuaian > 24 jam');
Artisan::command('kopdes:check-payments', fn () => $this->info('Dicek: '.app(PaymentService::class)->checkPending()))
    ->purpose('Cek status QRIS pending/unknown');
Artisan::command('kopdes:reevaluate-residents', fn () => $this->info('Warga dievaluasi: '.app(ResidentService::class)->reevaluateAll()))
    ->purpose('Evaluasi ulang blokir tunggakan/limit');
Artisan::command('kopdes:backup', function () {
    $b = app(BackupService::class)->create(null, 'SCHEDULED');
    $this->info('Backup: '.$b->status);
})->purpose('Backup terjadwal harian');

Schedule::command('kopdes:reevaluate-residents')->dailyAt('00:05');
Schedule::command('kopdes:wa-schedule')->dailyAt('00:10');
Schedule::command('kopdes:wa-dispatch')->everyFifteenMinutes();
Schedule::command('kopdes:expire-requests')->hourly();
Schedule::command('kopdes:check-payments')->everyMinute();
Schedule::command('kopdes:backup')->dailyAt('02:00');
Schedule::command('queue:work --stop-when-empty --tries=3')->everyMinute()->withoutOverlapping(); // fallback bila tanpa supervisor

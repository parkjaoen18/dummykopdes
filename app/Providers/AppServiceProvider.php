<?php

namespace App\Providers;

use App\Adapters\Payment\MockPaymentAdapter;
use App\Adapters\Payment\NullPaymentAdapter;
use App\Adapters\Payment\PaymentAdapter;
use App\Adapters\Printer\BrowserPrinterAdapter;
use App\Adapters\Printer\PrinterAdapter;
use App\Adapters\WhatsApp\MockWhatsAppAdapter;
use App\Adapters\WhatsApp\NullWhatsAppAdapter;
use App\Adapters\WhatsApp\WhatsAppAdapter;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Mock bertahan antar request (state di cache). Untuk provider nyata: ganti binding ini.
        $this->app->singleton(PaymentAdapter::class, fn () => config('kopdes.payment_provider') === 'mock'
            ? new MockPaymentAdapter : new NullPaymentAdapter);
        $this->app->singleton(WhatsAppAdapter::class, fn () => config('kopdes.wa_provider') === 'mock'
            ? new MockWhatsAppAdapter : new NullWhatsAppAdapter);
        $this->app->singleton(PrinterAdapter::class, BrowserPrinterAdapter::class);
    }

    public function boot(): void
    {
        // RBAC dari config/permissions.php: backend = sumber kebenaran, UI hanya menyembunyikan menu.
        foreach (config('permissions') as $ability => $roles) {
            Gate::define($ability, fn (User $user) => $user->isActive() && in_array($user->role, $roles, true));
        }
    }
}

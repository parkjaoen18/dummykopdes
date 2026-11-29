<?php

namespace App\Http\Middleware;

use App\Exceptions\KopdesException;
use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;

/** Mode maintenance: hanya Superadmin yang boleh beroperasi (dipakai untuk restore). */
class EnsureNotMaintenance
{
    public function handle(Request $request, Closure $next)
    {
        if (Setting::get('maintenance_mode', false) && $request->user()?->role !== 'superadmin') {
            throw new KopdesException('MAINTENANCE_MODE', null, [], 503);
        }

        return $next($request);
    }
}

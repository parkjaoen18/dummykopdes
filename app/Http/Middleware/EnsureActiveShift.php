<?php

namespace App\Http\Middleware;

use App\Exceptions\KopdesException;
use Closure;
use Illuminate\Http\Request;

/** Transaksi kasir wajib punya shift aktif. Shift dibagikan ke request sebagai atribut. */
class EnsureActiveShift
{
    public function handle(Request $request, Closure $next)
    {
        $shift = $request->user()?->activeShift();
        if (! $shift) {
            throw new KopdesException('SHIFT_NOT_ACTIVE', null, [], 409);
        }
        $request->attributes->set('shift', $shift);

        return $next($request);
    }
}

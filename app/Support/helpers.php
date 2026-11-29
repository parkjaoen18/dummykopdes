<?php

use App\Models\Setting;
use Illuminate\Support\Carbon;

if (! function_exists('rupiah')) {
    /** Format uang integer IDR: Rp12.500 */
    function rupiah(int|float|string|null $n): string
    {
        $n = (int) $n;

        return ($n < 0 ? '-' : '').'Rp'.number_format(abs($n), 0, ',', '.');
    }
}

if (! function_exists('coop_tz')) {
    function coop_tz(): string
    {
        return (string) Setting::get('timezone', 'Asia/Jakarta');
    }
}

if (! function_exists('local_time')) {
    /** Konversi timestamp (UTC) ke zona waktu koperasi. */
    function local_time($dt): ?Carbon
    {
        if (! $dt) {
            return null;
        }
        $c = $dt instanceof DateTimeInterface ? Carbon::instance($dt) : Carbon::parse($dt, 'UTC');

        return $c->setTimezone(coop_tz());
    }
}

if (! function_exists('local_now')) {
    function local_now(): Carbon
    {
        return Carbon::now(coop_tz());
    }
}

if (! function_exists('fmt_dt')) {
    function fmt_dt($dt, string $format = 'd/m/Y H:i'): string
    {
        $c = local_time($dt);

        return $c ? $c->format($format) : '-';
    }
}

if (! function_exists('fmt_day')) {
    /** Kolom DATE murni (tanpa konversi zona waktu), mis. jatuh tempo. */
    function fmt_day($d, string $format = 'd/m/Y'): string
    {
        return $d ? Carbon::parse($d)->format($format) : '-';
    }
}

if (! function_exists('idem_key')) {
    /** Key idempotency untuk form HTML (hidden input). */
    function idem_key(): string
    {
        return (string) \Illuminate\Support\Str::uuid();
    }
}

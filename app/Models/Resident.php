<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Resident extends Model
{
    protected $guarded = [];

    protected $hidden = ['nik_encrypted', 'nik_hash'];

    protected $casts = [
        'wa_consent' => 'boolean',
        'wa_opt_out' => 'boolean',
        'approved_at' => 'datetime',
    ];

    /** Blind index NIK (HMAC). Jangan ubah kunci setelah ada data. */
    public static function hashNik(string $nik): string
    {
        $key = config('kopdes.nik_index_key') ?: (string) config('app.key');

        return hash_hmac('sha256', $nik, $key);
    }

    public function setNik(string $nik): void
    {
        $this->nik_encrypted = Crypt::encryptString($nik);
        $this->nik_hash = self::hashNik($nik);
        $this->nik_last4 = substr($nik, -4);
    }

    /** NIK lengkap. Pemanggil WAJIB mencatat audit akses. */
    public function fullNik(): string
    {
        return Crypt::decryptString($this->nik_encrypted);
    }

    public function maskedNik(): string
    {
        return str_repeat('*', 12).$this->nik_last4;
    }

    public function invoices()
    {
        return $this->hasMany(DebtInvoice::class);
    }

    public function openInvoices()
    {
        return $this->invoices()->where('status', 'OPEN');
    }

    public function outstanding(): int
    {
        return (int) $this->openInvoices()->sum('remaining_amount');
    }

    public function refreshBalance(): void
    {
        $this->outstanding_amount_cache = $this->outstanding();
        $this->save();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

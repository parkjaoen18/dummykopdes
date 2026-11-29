<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $guarded = [];

    protected $casts = ['due_date' => 'date', 'voided_at' => 'datetime'];

    public const METHOD_LABEL = ['CASH' => 'Tunai', 'QRIS' => 'QRIS', 'DEBT' => 'Utang Warga'];

    public function items()
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function resident()
    {
        return $this->belongsTo(Resident::class);
    }

    public function invoice()
    {
        return $this->hasOne(DebtInvoice::class);
    }

    public function voidRequests()
    {
        return $this->hasMany(VoidRequest::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    public function isVoid(): bool
    {
        return $this->status === 'VOID';
    }
}

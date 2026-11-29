<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DebtInvoice extends Model
{
    protected $guarded = [];

    protected $casts = ['due_date' => 'date'];

    public function resident()
    {
        return $this->belongsTo(Resident::class);
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function allocations()
    {
        return $this->hasMany(DebtPaymentAllocation::class);
    }
}

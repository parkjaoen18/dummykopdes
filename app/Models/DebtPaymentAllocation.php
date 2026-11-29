<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DebtPaymentAllocation extends Model
{
    protected $guarded = [];

    public function invoice()
    {
        return $this->belongsTo(DebtInvoice::class, 'debt_invoice_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    protected $guarded = [];

    protected $casts = ['expires_at' => 'datetime', 'applied_at' => 'datetime'];

    public const TYPES = [
        'OPNAME_PLUS' => 'Opname (stok fisik lebih)',
        'OPNAME_MINUS' => 'Opname (stok fisik kurang)',
        'DAMAGED' => 'Barang rusak',
        'LOST' => 'Barang hilang',
        'RETURN_TO_SUPPLIER' => 'Retur ke supplier',
        'CORRECTION' => 'Koreksi',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductUnit extends Model
{
    protected $guarded = [];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /** Stok tersedia per satuan jual = floor(stok_dasar / rasio) */
    public function availableFor(Product $p): int
    {
        return intdiv(max(0, (int) $p->stock), max(1, (int) $this->conversion_ratio));
    }
}

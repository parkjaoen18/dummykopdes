<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = [];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function units()
    {
        return $this->hasMany(ProductUnit::class)->orderBy('conversion_ratio');
    }

    public function activeUnits()
    {
        return $this->hasMany(ProductUnit::class)->where('status', 'active')->orderBy('conversion_ratio');
    }

    public function isLowStock(): bool
    {
        return $this->stock <= $this->min_stock;
    }

    /**
     * Flag margin per satuan jual (design.md 8.4): HPP_MISSING, MARGIN_NEGATIVE, MARGIN_THIN.
     * Hanya untuk role yang boleh melihat HPP.
     *
     * @return array<int,array{unit:string,flag:string}>
     */
    public function marginFlags(): array
    {
        $flags = [];
        $thin = (int) Setting::get('margin_thin_pct', 10);
        foreach ($this->units as $u) {
            if ($u->status !== 'active') {
                continue;
            }
            if ($this->hpp_reference === null) {
                $flags[] = ['unit' => $u->unit_name, 'flag' => 'HPP_MISSING'];

                continue;
            }
            $cost = $this->hpp_reference * $u->conversion_ratio;
            if ($cost >= $u->sell_price) {
                $flags[] = ['unit' => $u->unit_name, 'flag' => 'MARGIN_NEGATIVE'];
            } elseif (($u->sell_price - $cost) * 100 < $thin * $u->sell_price) {
                $flags[] = ['unit' => $u->unit_name, 'flag' => 'MARGIN_THIN'];
            }
        }

        return $flags;
    }
}

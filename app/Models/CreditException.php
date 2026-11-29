<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreditException extends Model
{
    protected $guarded = [];

    protected $casts = ['expires_at' => 'datetime', 'used_at' => 'datetime'];

    public function resident()
    {
        return $this->belongsTo(Resident::class);
    }
}

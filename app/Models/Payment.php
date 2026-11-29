<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $guarded = [];

    protected $casts = ['expires_at' => 'datetime', 'verified_at' => 'datetime', 'meta' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, ['SUCCEEDED', 'FAILED', 'EXPIRED'], true);
    }
}

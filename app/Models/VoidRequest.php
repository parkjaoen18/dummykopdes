<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VoidRequest extends Model
{
    protected $guarded = [];

    protected $casts = ['expires_at' => 'datetime', 'approved_at' => 'datetime', 'applied_at' => 'datetime'];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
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

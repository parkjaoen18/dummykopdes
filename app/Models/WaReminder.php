<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaReminder extends Model
{
    protected $guarded = [];

    protected $casts = ['due_date' => 'date', 'scheduled_at' => 'datetime', 'sent_at' => 'datetime'];

    public function resident()
    {
        return $this->belongsTo(Resident::class);
    }
}

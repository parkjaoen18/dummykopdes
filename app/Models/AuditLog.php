<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Audit append-only: tidak boleh diubah/dihapus dari aplikasi. */
class AuditLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'before_masked' => 'array',
        'after_masked' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit log bersifat append-only.'));
        static::deleting(fn () => throw new LogicException('Audit log bersifat append-only.'));
    }
}

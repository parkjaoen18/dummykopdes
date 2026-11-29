<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $guarded = [];

    protected $hidden = ['password', 'pin_hash', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'pin_locked_until' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public const ROLES = [
        'kasir' => 'Kasir',
        'admin' => 'Admin/Gudang',
        'manager' => 'Manager',
        'superadmin' => 'Superadmin',
    ];

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function homeRoute(): string
    {
        return match ($this->role) {
            'kasir' => 'cashier.home',
            'admin' => 'admin.home',
            'manager' => 'manager.home',
            default => 'superadmin.home',
        };
    }

    public function activeShift(): ?Shift
    {
        return Shift::where('cashier_id', $this->id)->where('status', 'ACTIVE')->first();
    }
}

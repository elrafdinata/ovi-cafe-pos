<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'permissions', 'phone', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function isOwner(): bool
    {
        return $this->role === 'OWNER';
    }

    /** Owner selalu boleh. Karyawan hanya jika permission-nya diberikan Owner. */
    public function can_do(string $permission): bool
    {
        if ($this->isOwner()) {
            return true;
        }
        // Beranda selalu boleh (tujuan setelah masuk); tanpa ini karyawan lama yang belum punya izin itu kena 403.
        if (in_array($permission, \App\Support\Permissions::alwaysOn(), true)) {
            return true;
        }
        return in_array($permission, $this->permissions ?? [], true);
    }
}

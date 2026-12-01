<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const PEMINJAM = 'peminjam';
    public const ADMIN = 'admin_sarpras';
    public const SUPER_ADMIN = 'super_admin';
    public const PIMPINAN = 'pimpinan';

    public const ROLE_LABELS = [
        self::PEMINJAM => 'Peminjam',
        self::ADMIN => 'Admin Sarpras',
        self::SUPER_ADMIN => 'Super Admin',
        self::PIMPINAN => 'Pimpinan',
    ];

    protected $fillable = [
        'name', 'identifier', 'email', 'organization', 'phone', 'role',
        'password', 'failed_attempts', 'locked_until', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'locked_until' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class)->latest();
    }

    /** Admin Sarpras dan Super Admin boleh memproses pengajuan dan serah terima. */
    public function isAdmin(): bool
    {
        return in_array($this->role, [self::ADMIN, self::SUPER_ADMIN], true);
    }

    public function isPeminjam(): bool
    {
        return $this->role === self::PEMINJAM;
    }

    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->role] ?? $this->role;
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function homeRoute(): string
    {
        return match ($this->role) {
            self::ADMIN, self::SUPER_ADMIN => 'admin.bookings.index',
            self::PIMPINAN => 'reports.index',
            default => 'catalog.index',
        };
    }
}

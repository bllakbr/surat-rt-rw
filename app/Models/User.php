<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_WARGA = 'warga';

    protected $attributes = [
        'is_active' => true,
        'is_super_admin' => false,
    ];

    /**
     * Kolom yang boleh diisi lewat form (mass assignment).
     * 'role' sengaja TIDAK dimasukkan supaya warga tidak bisa
     * menjadikan dirinya admin lewat form.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'nik',
        'no_hp',
        'alamat',
        'rt',
        'rw',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_super_admin' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isSuperAdmin(): bool
    {
        $configuredEmail = config('seeding.admin_email');
        $configuredEmail = is_string($configuredEmail) ? trim($configuredEmail) : null;

        return $this->isAdmin()
            && ($this->is_super_admin
                || (is_string($configuredEmail)
                    && $configuredEmail !== ''
                    && strcasecmp($this->email, $configuredEmail) === 0));
    }

    public function isWarga(): bool
    {
        return $this->role === self::ROLE_WARGA;
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    /**
     * Profil lengkap = NIK, no HP, alamat, RT, dan RW semuanya terisi.
     */
    public function isProfileComplete(): bool
    {
        return filled($this->nik)
            && filled($this->no_hp)
            && filled($this->alamat)
            && filled($this->rt)
            && filled($this->rw);
    }

    public function letterRequests(): HasMany
    {
        return $this->hasMany(LetterRequest::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(AdminInvitation::class);
    }

    public function latestInvitation(): HasOne
    {
        return $this->hasOne(AdminInvitation::class)->latestOfMany();
    }

    public function staffAudits(): HasMany
    {
        return $this->hasMany(StaffAudit::class, 'target_user_id');
    }
}

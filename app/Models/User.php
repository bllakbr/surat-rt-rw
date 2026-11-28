<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_WARGA = 'warga';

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
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isWarga(): bool
    {
        return $this->role === self::ROLE_WARGA;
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
}
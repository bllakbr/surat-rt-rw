<?php

namespace App\Models;

use App\Enums\UserVerificationStatus;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use RuntimeException;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_WARGA = 'warga';

    public const NIK_PATTERN = '/^[0-9]{16}$/';

    protected $attributes = [
        'is_active' => true,
        'is_super_admin' => false,
        'verification_status' => 'belum_lengkap',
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
        'notification_email_enabled',
        'notification_in_app_enabled',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'ktp_path',
        'nik_hash',
    ];

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if (! $user->isDirty('nik')) {
                return;
            }

            $user->nik_hash = $user->nik === null
                ? null
                : self::hashNik($user->nik);
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_super_admin' => 'boolean',
            'notification_email_enabled' => 'boolean',
            'notification_in_app_enabled' => 'boolean',
            'last_login_at' => 'datetime',
            'verification_status' => UserVerificationStatus::class,
            'verification_reviewed_at' => 'datetime',
            'privacy_accepted_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'anonymized_at' => 'datetime',
            'nik' => 'encrypted',
        ];
    }

    public static function hashNik(string $nik): string
    {
        $key = config('privacy.nik_hmac_key');

        if (! is_string($key) || $key === '') {
            throw new RuntimeException('NIK HMAC key is not configured.');
        }

        return hash_hmac('sha256', $nik, $key);
    }

    public function maskedNik(): ?string
    {
        if (! is_string($this->nik) || strlen($this->nik) !== 16) {
            return null;
        }

        return substr($this->nik, 0, 4).str_repeat('*', 8).substr($this->nik, -4);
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
        return preg_match(self::NIK_PATTERN, (string) $this->nik) === 1
            && preg_match('/^62[0-9]{9,13}$/', (string) $this->no_hp) === 1
            && filled($this->alamat)
            && preg_match('/^\d{1,3}$/', (string) $this->rt) === 1
            && preg_match('/^\d{1,3}$/', (string) $this->rw) === 1;
    }

    public function isVerificationPending(): bool
    {
        return $this->verification_status === UserVerificationStatus::MenungguVerifikasi;
    }

    public function isVerified(): bool
    {
        return $this->verification_status === UserVerificationStatus::Terverifikasi;
    }

    public static function normalizePhoneNumber(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $phone = preg_replace('/[\s()-]+/', '', trim($phone)) ?? '';

        if (str_starts_with($phone, '+62')) {
            return substr($phone, 1);
        }

        if (str_starts_with($phone, '0')) {
            return '62'.substr($phone, 1);
        }

        return $phone;
    }

    public static function normalizeRtRw(?string $value): ?string
    {
        if ($value === null || ! preg_match('/^\d{1,3}$/', $value)) {
            return $value;
        }

        return str_pad($value, 3, '0', STR_PAD_LEFT);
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

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_id');
    }
}

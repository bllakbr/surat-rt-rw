<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LetterRequest extends Model
{
    public const STATUS_DIAJUKAN = 'diajukan';

    public const STATUS_DIVERIFIKASI = 'diverifikasi';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    /**
     * Alur status yang diizinkan: status sekarang => status berikutnya.
     */
    public const TRANSITIONS = [
        self::STATUS_DIAJUKAN => [self::STATUS_DIVERIFIKASI],
        self::STATUS_DIVERIFIKASI => [self::STATUS_DISETUJUI, self::STATUS_DITOLAK],
    ];

    protected $fillable = [
        'letter_type_id',
        'purpose',
        'attachment',
        'attachments',
        'additional_data',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }

    public function requestLogs(): HasMany
    {
        return $this->hasMany(RequestLog::class);
    }

    public function allowedTransitions(): array
    {
        return self::TRANSITIONS[$this->status] ?? [];
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'attachments' => 'array',
            'additional_data' => 'array',
        ];
    }

    /**
     * Generate nomor surat otomatis berformat: {Urut}/RT.{rt}/RW.{rw}/{BulanRomawi}/{Tahun}
     * Contoh: 001/RT.01/RW.02/XI/2026
     */
    public static function generateLetterNumber(self $letterRequest): string
    {
        $now = now();
        $month = $now->month;

        $romanMonths = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];
        $romanMonth = $romanMonths[$month] ?? 'I';

        // Hitung berapa surat yang sudah disetujui & memiliki nomor di tahun berjalan
        $yearStart = $now->copy()->startOfYear();
        $yearEnd = $yearStart->copy()->addYear();
        $count = self::where('approved_at', '>=', $yearStart)
            ->where('approved_at', '<', $yearEnd)
            ->whereNotNull('letter_number')
            ->count();

        $user = $letterRequest->relationLoaded('user') ? $letterRequest->user : $letterRequest->user()->first();
        $rt = $user?->rt ? str_pad((string) $user->rt, 2, '0', STR_PAD_LEFT) : '01';
        $rw = $user?->rw ? str_pad((string) $user->rw, 2, '0', STR_PAD_LEFT) : '01';

        // Pastikan nomor surat unik dan belum pernah dipakai
        do {
            $count++;
            $sequence = str_pad((string) $count, 3, '0', STR_PAD_LEFT);
            $candidate = "{$sequence}/RT.{$rt}/RW.{$rw}/{$romanMonth}/{$yearStart->year}";
        } while (self::where('letter_number', $candidate)->exists());

        return $candidate;
    }
}

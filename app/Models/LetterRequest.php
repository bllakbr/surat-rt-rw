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
}

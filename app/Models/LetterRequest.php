<?php

namespace App\Models;

use App\Enums\LetterRequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class LetterRequest extends Model
{
    protected $fillable = [
        'letter_type_id',
        'purpose',
        'attachment',
        'attachments',
        'additional_data',
    ];

    protected static function booted(): void
    {
        static::saving(function (LetterRequest $letterRequest): void {
            $letterRequest->ensureVerificationMetadata();
        });
    }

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

    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by_id');
    }

    public function ensureVerificationMetadata(): void
    {
        if (! in_array($this->status, [
            LetterRequestStatus::Disetujui,
            LetterRequestStatus::Selesai,
        ], true)) {
            return;
        }

        if ($this->verification_token === null) {
            $this->verification_token = (string) Str::uuid();
        }

        if ($this->approved_at === null) {
            $this->approved_at = now();
        }

        if ($this->expires_at === null && $this->letterType->validity_days !== null) {
            $this->expires_at = $this->approved_at->copy()
                ->addDays($this->letterType->validity_days);
        }
    }

    public function isVerificationValid(): bool
    {
        return $this->verification_token !== null
            && in_array($this->status, [
                LetterRequestStatus::Disetujui,
                LetterRequestStatus::Selesai,
            ], true)
            && $this->revoked_at === null
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function maskedApplicantName(): string
    {
        return collect(preg_split('/\s+/', trim($this->user->name), -1, PREG_SPLIT_NO_EMPTY))
            ->map(function (string $word): string {
                $length = mb_strlen($word);

                return $length <= 1
                    ? '*'
                    : mb_substr($word, 0, 1).str_repeat('*', $length - 1);
            })
            ->implode(' ');
    }

    /**
     * @return array<int, LetterRequestStatus>
     */
    public function allowedTransitions(): array
    {
        return $this->status->allowedTransitions();
    }

    /**
     * @return array<int, LetterRequestStatus>
     */
    public function adminAllowedTransitions(): array
    {
        return array_values(array_filter(
            $this->allowedTransitions(),
            fn (LetterRequestStatus $status): bool => ! in_array(
                $status,
                [LetterRequestStatus::Diajukan, LetterRequestStatus::Dibatalkan],
                true,
            ),
        ));
    }

    public function canTransitionTo(LetterRequestStatus|string $status): bool
    {
        $status = $status instanceof LetterRequestStatus
            ? $status
            : LetterRequestStatus::tryFrom($status);

        return $status !== null && $this->status->canTransitionTo($status);
    }

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'attachments' => 'array',
            'additional_data' => 'array',
            'status' => LetterRequestStatus::class,
        ];
    }
}

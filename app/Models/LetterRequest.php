<?php

namespace App\Models;

use App\Enums\LetterRequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LetterRequest extends Model
{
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
            'attachments' => 'array',
            'additional_data' => 'array',
            'status' => LetterRequestStatus::class,
        ];
    }
}

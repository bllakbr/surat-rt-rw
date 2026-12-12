<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LetterType extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_active',
        'template_body',
        'additional_fields',
        'required_attachments',
        'validity_days',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'additional_fields' => 'array',
            'required_attachments' => 'array',
            'validity_days' => 'integer',
        ];
    }

    public function letterRequests(): HasMany
    {
        return $this->hasMany(LetterRequest::class);
    }

    public function canBeDeleted(): bool
    {
        if (array_key_exists('letter_requests_count', $this->attributes)) {
            return (int) $this->attributes['letter_requests_count'] === 0;
        }

        return ! $this->letterRequests()->exists();
    }
}

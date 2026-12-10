<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TemporaryUpload extends Model
{
    protected $fillable = [
        'token',
        'user_id',
        'attachment_key',
        'path',
        'mime_type',
        'byte_size',
        'expires_at',
        'claimed_at',
    ];

    protected function casts(): array
    {
        return [
            'byte_size' => 'integer',
            'expires_at' => 'datetime',
            'claimed_at' => 'datetime',
        ];
    }
}

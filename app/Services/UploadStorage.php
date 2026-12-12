<?php

namespace App\Services;

use DateTimeInterface;
use Illuminate\Support\Facades\URL;
use InvalidArgumentException;

class UploadStorage
{
    public static function disk(): string
    {
        self::assertSafeConfiguration();

        return (string) config('filesystems.uploads_disk', 's3');
    }

    public static function localMode(): bool
    {
        self::assertSafeConfiguration();

        return config('app.env') === 'local'
            && config('filesystems.uploads_disk') === 'local_private';
    }

    public static function assertSafeConfiguration(): void
    {
        $disk = config('filesystems.uploads_disk', 's3');

        if (config('app.env') !== 'local' && $disk !== 's3') {
            throw new InvalidArgumentException(
                'UPLOADS_DISK selain s3 hanya diizinkan saat APP_ENV=local.',
            );
        }

        if (config('app.env') === 'local' && ! in_array($disk, ['s3', 'local_private'], true)) {
            throw new InvalidArgumentException(
                'UPLOADS_DISK lokal yang didukung hanya local_private.',
            );
        }
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{url: string, headers: array<string, string>}
     */
    public static function localTemporaryUploadUrl(
        string $path,
        DateTimeInterface $expiration,
        array $options = [],
    ): array {
        $token = pathinfo($path, PATHINFO_FILENAME);

        if (! preg_match('/^[0-9a-f-]{36}$/i', $token)) {
            throw new InvalidArgumentException('Invalid local temporary upload path.');
        }

        $headers = isset($options['ContentType'])
            ? ['Content-Type' => (string) $options['ContentType']]
            : [];

        return [
            'url' => URL::temporarySignedRoute(
                'local-uploads.store',
                $expiration,
                ['token' => $token],
            ),
            'headers' => $headers,
        ];
    }
}

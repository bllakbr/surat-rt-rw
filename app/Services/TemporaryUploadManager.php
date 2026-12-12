<?php

namespace App\Services;

use App\Models\TemporaryUpload;
use App\Models\User;
use Aws\Exception\AwsException;
use finfo;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class TemporaryUploadManager
{
    /**
     * @return array{token: string, url: string, headers: array<string, string>, expires_at: string}
     */
    public function createSignedUpload(
        User $user,
        string $attachmentKey,
        string $mimeType,
        int $byteSize,
    ): array {
        $token = (string) Str::uuid();
        $path = "temporary-uploads/{$user->id}/{$token}.{$this->extensionFor($mimeType)}";
        $expiresAt = now()->addMinutes(10);
        $diskName = UploadStorage::disk();

        if ($diskName === 's3' && blank(config('filesystems.disks.s3.bucket'))) {
            Log::error('AWS_BUCKET belum diisi; URL unggahan sementara tidak dapat dibuat.');

            throw new UploadStorageUnavailableException;
        }

        $disk = Storage::disk($diskName);
        $signedUpload = $disk->temporaryUploadUrl(
            $path,
            $expiresAt,
            ['ContentType' => $mimeType],
        );

        TemporaryUpload::create([
            'token' => $token,
            'user_id' => $user->id,
            'attachment_key' => $attachmentKey,
            'path' => $path,
            'mime_type' => $mimeType,
            'byte_size' => $byteSize,
            'expires_at' => $expiresAt,
        ]);

        return [
            'token' => $token,
            'url' => $signedUpload['url'],
            'headers' => $signedUpload['headers'],
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    public function findPendingUpload(User $user, string $token, string $attachmentKey): TemporaryUpload
    {
        return TemporaryUpload::query()
            ->where('token', $token)
            ->where('user_id', $user->id)
            ->where('attachment_key', $attachmentKey)
            ->whereNull('claimed_at')
            ->where('expires_at', '>', now())
            ->firstOr(function () use ($attachmentKey): never {
                throw ValidationException::withMessages([
                    $this->errorKey($attachmentKey) => 'Unggahan kedaluwarsa atau tidak valid. Pilih file kembali.',
                ]);
            });
    }

    public function promote(TemporaryUpload $upload): string
    {
        $disk = Storage::disk(UploadStorage::disk());
        $client = null;
        $bucket = null;

        if ($disk instanceof AwsS3V3Adapter) {
            $client = $disk->getClient();
            $bucket = config('filesystems.disks.s3.bucket');

            try {
                $metadata = $client->headObject([
                    'Bucket' => $bucket,
                    'Key' => $upload->path,
                ]);
                $sample = (string) $client->getObject([
                    'Bucket' => $bucket,
                    'Key' => $upload->path,
                    'Range' => 'bytes=0-1023',
                ])['Body'];
            } catch (AwsException $exception) {
                if (in_array($exception->getAwsErrorCode(), ['NoSuchKey', 'NotFound'], true)) {
                    throw ValidationException::withMessages([
                        $this->errorKey($upload->attachment_key) => 'File tidak ditemukan di penyimpanan. Pilih file kembali.',
                    ]);
                }

                throw $exception;
            }

            $actualSize = (int) $metadata['ContentLength'];
            $actualMimeType = (string) ($metadata['ContentType'] ?? '');
        } else {
            if (! $disk->exists($upload->path)) {
                throw ValidationException::withMessages([
                    $this->errorKey($upload->attachment_key) => 'File tidak ditemukan di penyimpanan. Pilih file kembali.',
                ]);
            }

            $actualSize = $disk->size($upload->path);
            $actualMimeType = (string) $disk->mimeType($upload->path);
            $sample = file_get_contents($disk->path($upload->path), false, null, 0, 1024);

            if ($sample === false) {
                throw new RuntimeException('Unable to inspect the uploaded file.');
            }
        }

        $detectedMimeType = (new finfo(FILEINFO_MIME_TYPE))->buffer($sample);

        if (
            $actualSize < 1
            || $actualSize > 2_097_152
            || $actualSize !== $upload->byte_size
            || $actualMimeType !== $upload->mime_type
            || $detectedMimeType !== $upload->mime_type
        ) {
            $disk->delete($upload->path);

            throw ValidationException::withMessages([
                $this->errorKey($upload->attachment_key) => 'Jenis atau ukuran file tidak valid. Pilih file kembali.',
            ]);
        }

        $path = "attachments/{$upload->user_id}/".Str::uuid().'.'.$this->extensionFor($upload->mime_type);

        if ($client !== null) {
            try {
                $object = $client->getObject([
                    'Bucket' => $bucket,
                    'Key' => $upload->path,
                ]);
                $client->putObject([
                    'Bucket' => $bucket,
                    'Key' => $path,
                    'Body' => (string) $object['Body'],
                    'ContentType' => $upload->mime_type,
                ]);
            } catch (AwsException $exception) {
                if (in_array($exception->getAwsErrorCode(), ['NoSuchKey', 'NotFound'], true)) {
                    throw ValidationException::withMessages([
                        $this->errorKey($upload->attachment_key) => 'File tidak ditemukan di penyimpanan. Pilih file kembali.',
                    ]);
                }

                throw $exception;
            }
        } elseif (! $disk->copy($upload->path, $path)) {
            throw new RuntimeException('Unable to copy the uploaded file into permanent storage.');
        }

        return $path;
    }

    /**
     * @param  array<int, string>  $paths
     */
    public function deletePermanentFiles(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk(UploadStorage::disk())->delete($paths);
        }
    }

    public function pruneExpired(int $limit): int
    {
        $uploads = TemporaryUpload::query()
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->limit($limit)
            ->get();

        foreach ($uploads as $upload) {
            if (! Storage::disk(UploadStorage::disk())->delete($upload->path)) {
                throw new RuntimeException('Unable to delete an expired temporary upload.');
            }

            $upload->delete();
        }

        return $uploads->count();
    }

    public function receiveLocalUpload(User $user, string $token, string $contents, ?int $contentLength): void
    {
        $upload = TemporaryUpload::query()
            ->where('token', $token)
            ->whereNull('claimed_at')
            ->where('expires_at', '>', now())
            ->firstOrFail();

        abort_unless($upload->user_id === $user->id, 403);

        if (! UploadStorage::localMode()) {
            throw new RuntimeException('Local uploads are not enabled.');
        }

        $allowedMimeTypes = ['image/jpeg', 'image/png', 'application/pdf'];

        if (! in_array($upload->mime_type, $allowedMimeTypes, true)) {
            throw ValidationException::withMessages([
                'file' => 'Jenis atau ukuran file tidak valid. Pilih file kembali.',
            ]);
        }

        $expectedPath = "temporary-uploads/{$user->id}/{$token}.{$this->extensionFor($upload->mime_type)}";
        $actualSize = strlen($contents);

        if (
            $upload->path !== $expectedPath
            || $actualSize < 1
            || $actualSize > 2_097_152
            || ($contentLength !== null && $contentLength !== $actualSize)
            || $actualSize !== $upload->byte_size
        ) {
            throw ValidationException::withMessages([
                'file' => 'Jenis atau ukuran file tidak valid. Pilih file kembali.',
            ]);
        }

        $detectedMimeType = (new finfo(FILEINFO_MIME_TYPE))->buffer($contents);

        if ($detectedMimeType !== $upload->mime_type) {
            throw ValidationException::withMessages([
                'file' => 'Jenis atau ukuran file tidak valid. Pilih file kembali.',
            ]);
        }

        if (! Storage::disk(UploadStorage::disk())->put($upload->path, $contents)) {
            throw new RuntimeException('Unable to store the local temporary upload.');
        }
    }

    private function extensionFor(string $mimeType): string
    {
        return match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'application/pdf' => 'pdf',
            default => throw new RuntimeException('Unsupported temporary upload MIME type.'),
        };
    }

    private function errorKey(string $attachmentKey): string
    {
        return $attachmentKey === 'attachment'
            ? 'attachment'
            : 'attachments.'.$attachmentKey;
    }
}

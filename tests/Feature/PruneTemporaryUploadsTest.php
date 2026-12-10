<?php

namespace Tests\Feature;

use App\Models\TemporaryUpload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PruneTemporaryUploadsTest extends TestCase
{
    use RefreshDatabase;

    public function test_cleanup_endpoint_is_not_found_without_a_valid_secret(): void
    {
        config(['services.vercel.cron_secret' => 'cron-test-secret']);

        $this->get(route('cron.prune-temporary-uploads'))
            ->assertNotFound();
    }

    public function test_authorized_cleanup_removes_expired_storage_files_and_records(): void
    {
        config(['services.vercel.cron_secret' => 'cron-test-secret']);
        Storage::fake('s3');
        $upload = TemporaryUpload::create([
            'token' => (string) Str::uuid(),
            'user_id' => User::factory()->create()->id,
            'attachment_key' => 'foto-ktp',
            'path' => 'temporary-uploads/expired.pdf',
            'mime_type' => 'application/pdf',
            'byte_size' => 100,
            'expires_at' => now()->subMinute(),
        ]);
        Storage::disk('s3')->put($upload->path, '%PDF-1.4 expired');

        $this->get(route('cron.prune-temporary-uploads'), [
            'Authorization' => 'Bearer cron-test-secret',
        ])
            ->assertOk()
            ->assertJsonPath('output', 'Removed 1 expired temporary upload(s).');

        $this->assertDatabaseMissing('temporary_uploads', ['id' => $upload->id]);
        Storage::disk('s3')->assertMissing($upload->path);
    }
}

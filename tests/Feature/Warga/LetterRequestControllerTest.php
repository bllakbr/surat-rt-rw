<?php

namespace Tests\Feature\Warga;

use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\User;
use Aws\Command;
use Aws\Exception\AwsException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class LetterRequestControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_for_letter_requests(): void
    {
        $this->get(route('warga.letter-requests.index'))
            ->assertRedirect(route('login'));
    }

    public function test_warga_letter_request_list_ignores_corrupted_cached_type_options(): void
    {
        $warga = $this->createWarga();
        $this->createLetterType();
        Cache::put('letter-types.options.v2', ['legacy string value'], 3600);

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.index'))
            ->assertOk()
            ->assertSee('Surat Keterangan Domisili');
    }

    public function test_warga_submission_stores_attachment_and_initial_status_log(): void
    {
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();
        $disk = config('filesystems.default');
        $attachmentContent = '%PDF-1.4 sample attachment';
        config([
            'filesystems.disks.s3.key' => 'test-key',
            'filesystems.disks.s3.secret' => 'test-secret',
        ]);
        Storage::fake($disk);
        Log::spy();

        $this->actingAs($warga)
            ->post(route('warga.letter-requests.store'), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengurus surat keterangan domisili.',
                'attachment' => UploadedFile::fake()->createWithContent('lampiran.pdf', $attachmentContent),
            ])
            ->assertRedirect(route('warga.letter-requests.index'));

        $letterRequest = LetterRequest::query()
            ->where('user_id', $warga->id)
            ->sole();

        $this->assertSame(LetterRequest::STATUS_DIAJUKAN, $letterRequest->status);
        $this->assertDatabaseHas('request_logs', [
            'letter_request_id' => $letterRequest->id,
            'user_id' => $warga->id,
            'status' => LetterRequest::STATUS_DIAJUKAN,
        ]);
        Storage::disk($disk)->assertExists($letterRequest->attachment);

        Log::shouldHaveReceived('warning')
            ->with('Warga letter request attachment diagnostics', \Mockery::on(
                fn (array $context): bool => $context === [
                    'attachment_has_file' => true,
                    'attachment_size_bytes' => strlen($attachmentContent),
                    'attachment_upload_error' => UPLOAD_ERR_OK,
                    'default_disk' => $disk,
                    's3_key_configured' => true,
                    's3_secret_configured' => true,
                    'exception_class' => null,
                    'aws_error_code' => null,
                ],
            ))
            ->once();
    }

    public function test_warga_submission_continues_when_attachment_storage_fails(): void
    {
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();
        $awsException = new AwsException(
            'AWS storage error',
            new Command('PutObject'),
            ['code' => 'AccessDenied'],
        );
        $storageException = new RuntimeException('Storage unavailable', 0, $awsException);
        Log::spy();

        Storage::shouldReceive('disk')
            ->once()
            ->andThrow($storageException);

        $this->actingAs($warga)
            ->post(route('warga.letter-requests.store'), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengurus surat keterangan domisili.',
                'attachment' => UploadedFile::fake()->createWithContent(
                    'lampiran.pdf',
                    '%PDF-1.4 sample attachment',
                ),
            ])
            ->assertRedirect(route('warga.letter-requests.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('letter_requests', [
            'user_id' => $warga->id,
            'letter_type_id' => $letterType->id,
            'status' => LetterRequest::STATUS_DIAJUKAN,
        ]);

        Log::shouldHaveReceived('warning')
            ->with('Warga letter request attachment storage failed', \Mockery::on(
                fn (array $context): bool => $context === [
                    'exception_class' => RuntimeException::class,
                    'aws_error_code' => 'AccessDenied',
                ],
            ))
            ->once();
    }

    public function test_warga_submission_does_not_store_a_false_attachment_path(): void
    {
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();
        $disk = \Mockery::mock();
        $disk->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::shouldReceive('disk')->once()->andReturn($disk);
        Log::spy();

        $this->actingAs($warga)
            ->post(route('warga.letter-requests.store'), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengurus surat keterangan domisili.',
                'attachment' => UploadedFile::fake()->createWithContent(
                    'lampiran.pdf',
                    '%PDF-1.4 sample attachment',
                ),
            ])
            ->assertRedirect(route('warga.letter-requests.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('letter_requests', [
            'user_id' => $warga->id,
            'letter_type_id' => $letterType->id,
            'attachment' => null,
        ]);

        Log::shouldHaveReceived('warning')
            ->with('Warga letter request attachment storage returned false', \Mockery::on(
                fn (array $context): bool => $context === [
                    'exception_class' => null,
                    'aws_error_code' => null,
                ],
            ))
            ->once();
    }

    public function test_warga_update_preserves_existing_attachment_when_replacement_returns_false(): void
    {
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
            'status' => LetterRequest::STATUS_DIAJUKAN,
            'attachment' => 'attachments/current.pdf',
        ]);
        $disk = \Mockery::mock();
        $disk->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::shouldReceive('disk')->once()->andReturn($disk);
        Log::spy();

        $this->actingAs($warga)
            ->put(route('warga.letter-requests.update', $letterRequest), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengurus surat keterangan domisili dengan data terbaru.',
                'attachment' => UploadedFile::fake()->createWithContent(
                    'pengganti.pdf',
                    '%PDF-1.4 replacement attachment',
                ),
            ])
            ->assertRedirect(route('warga.letter-requests.show', $letterRequest))
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('letter_requests', [
            'id' => $letterRequest->id,
            'attachment' => 'attachments/current.pdf',
        ]);

        Log::shouldHaveReceived('warning')
            ->with('Warga letter request attachment replacement returned false', \Mockery::on(
                fn (array $context): bool => $context === [
                    'exception_class' => null,
                    'aws_error_code' => null,
                ],
            ))
            ->once();
    }

    public function test_warga_update_logs_and_preserves_attachment_when_replacement_throws(): void
    {
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
            'status' => LetterRequest::STATUS_DIAJUKAN,
            'attachment' => 'attachments/current.pdf',
        ]);
        Storage::shouldReceive('disk')
            ->once()
            ->andThrow(new RuntimeException('Storage unavailable'));
        Log::spy();

        $this->actingAs($warga)
            ->put(route('warga.letter-requests.update', $letterRequest), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengurus surat keterangan domisili dengan data terbaru.',
                'attachment' => UploadedFile::fake()->createWithContent(
                    'pengganti.pdf',
                    '%PDF-1.4 replacement attachment',
                ),
            ])
            ->assertServerError();

        $this->assertDatabaseHas('letter_requests', [
            'id' => $letterRequest->id,
            'attachment' => 'attachments/current.pdf',
        ]);

        Log::shouldHaveReceived('warning')
            ->with('Warga letter request attachment replacement failed', \Mockery::on(
                fn (array $context): bool => $context === [
                    'exception_class' => RuntimeException::class,
                    'aws_error_code' => null,
                ],
            ))
            ->once();
    }

    public function test_warga_can_download_their_own_attachment(): void
    {
        $warga = $this->createWarga();
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $this->createLetterType()->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
            'attachment' => 'attachments/milik-sendiri.pdf',
        ]);
        $disk = config('filesystems.default');
        Storage::fake($disk);
        Storage::disk($disk)->put($letterRequest->attachment, '%PDF-1.4 sample attachment');

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.attachment', $letterRequest))
            ->assertOk();
    }

    public function test_warga_cannot_download_another_wargas_attachment(): void
    {
        $owner = $this->createWarga();
        $otherWarga = $this->createWarga();
        $letterRequest = $owner->letterRequests()->create([
            'letter_type_id' => $this->createLetterType()->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
            'attachment' => 'attachments/milik-warga-lain.pdf',
        ]);
        $disk = config('filesystems.default');
        Storage::fake($disk);
        Storage::disk($disk)->put($letterRequest->attachment, '%PDF-1.4 sample attachment');

        $this->actingAs($otherWarga)
            ->get(route('warga.letter-requests.attachment', $letterRequest))
            ->assertForbidden();
    }

    private function createWarga(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_WARGA,
            'nik' => fake()->unique()->numerify('################'),
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Contoh No. 1',
            'rt' => '01',
            'rw' => '02',
        ]);
    }

    private function createLetterType(): LetterType
    {
        return LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
    }
}

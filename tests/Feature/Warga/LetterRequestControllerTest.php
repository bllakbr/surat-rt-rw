<?php

namespace Tests\Feature\Warga;

use App\Enums\LetterRequestStatus;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\RtRwSetting;
use App\Models\TemporaryUpload;
use App\Models\User;
use App\Services\UploadStorage;
use Aws\Command;
use Aws\Exception\AwsException;
use Aws\Result;
use Aws\S3\S3Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class LetterRequestControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_upload_disk_stays_on_s3_without_local_upload_route(): void
    {
        $this->fakeS3Disk();

        $this->assertSame('s3', UploadStorage::disk());
        $this->assertFalse(Route::has('local-uploads.store'));
    }

    public function test_empty_s3_bucket_returns_a_friendly_503_response(): void
    {
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();
        config([
            'filesystems.uploads_disk' => 's3',
            'filesystems.disks.s3.bucket' => null,
        ]);
        Storage::forgetDisk('s3');
        Log::spy();

        $this->actingAs($warga)
            ->postJson(route('warga.letter-requests.upload-url'), [
                'letter_type_id' => $letterType->id,
                'attachment_key' => 'attachment',
                'mime_type' => 'application/pdf',
                'byte_size' => 20,
            ])
            ->assertServiceUnavailable()
            ->assertJsonPath(
                'message',
                'Unggahan sementara belum tersedia. Silakan coba lagi nanti.',
            );

        Log::shouldHaveReceived('error')
            ->with('AWS_BUCKET belum diisi; URL unggahan sementara tidak dapat dibuat.')
            ->once();
    }

    public function test_unverified_warga_get_create_redirected_to_profile(): void
    {
        $warga = User::factory()->pendingVerification()->create([
            'role' => User::ROLE_WARGA,
        ]);

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.create'))
            ->assertRedirect('/profile')
            ->assertSessionHas(
                'error',
                'Profil Anda belum terverifikasi. Lengkapi data profil agar dapat mengajukan surat.',
            );
    }

    public function test_unverified_warga_post_store_is_rejected_and_not_saved(): void
    {
        $warga = User::factory()->pendingVerification()->create([
            'role' => User::ROLE_WARGA,
        ]);
        $letterType = $this->createLetterType();

        $this->actingAs($warga)
            ->post(route('warga.letter-requests.store'), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengurus surat keterangan domisili.',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('letter_requests', [
            'user_id' => $warga->id,
        ]);
    }

    public function test_unverified_warga_json_store_receives_forbidden(): void
    {
        $warga = User::factory()->pendingVerification()->create([
            'role' => User::ROLE_WARGA,
        ]);
        $letterType = $this->createLetterType();

        $this->actingAs($warga)
            ->postJson(route('warga.letter-requests.store'), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengurus surat keterangan domisili.',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('letter_requests', [
            'user_id' => $warga->id,
        ]);
    }

    public function test_verified_warga_get_create_returns_ok(): void
    {
        $warga = $this->createWarga();
        $this->createLetterType();

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.create'))
            ->assertOk();
    }

    public function test_verified_warga_create_form_contains_direct_upload_markup(): void
    {
        $warga = $this->createWarga();
        $this->createLetterType();

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.create'))
            ->assertOk()
            ->assertSee('data-direct-upload-form', false)
            ->assertSee('id="required-attachments"', false);
    }

    public function test_verified_warga_post_store_saves_valid_request(): void
    {
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();

        $this->actingAs($warga)
            ->post(route('warga.letter-requests.store'), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengurus surat keterangan domisili.',
            ])
            ->assertRedirect(route('warga.letter-requests.index'));

        $this->assertDatabaseHas('letter_requests', [
            'user_id' => $warga->id,
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
    }

    public function test_unverified_warga_can_still_access_letter_request_list(): void
    {
        $warga = User::factory()->pendingVerification()->create([
            'role' => User::ROLE_WARGA,
        ]);

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.index'))
            ->assertOk();
    }

    public function test_guest_is_redirected_to_login_for_letter_requests(): void
    {
        $this->get(route('warga.letter-requests.index'))
            ->assertRedirect(route('login'));
    }

    public function test_warga_with_incomplete_profile_is_redirected_to_profile_before_authorization(): void
    {
        $warga = User::factory()->incompleteProfile()->create([
            'role' => User::ROLE_WARGA,
        ]);

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.create'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('error');
    }

    public function test_warga_with_unverified_email_can_open_create_but_profile_verification_still_blocks_it(): void
    {
        $warga = User::factory()->unverified()->create([
            'role' => User::ROLE_WARGA,
        ]);

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.create'))
            ->assertOk();
    }

    public function test_warga_with_pending_verification_is_redirected_to_profile(): void
    {
        $warga = User::factory()->pendingVerification()->create([
            'role' => User::ROLE_WARGA,
        ]);

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.create'))
            ->assertRedirect('/profile')
            ->assertSessionHas('error');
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

    public function test_warga_letter_request_list_shows_letter_numbers_and_sorts_by_date(): void
    {
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();
        $olderRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Pengajuan lama.',
        ]);
        $olderRequest->forceFill(['created_at' => now()->subDay()])->saveQuietly();

        $newerRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Pengajuan baru.',
        ]);
        $newerRequest->forceFill([
            'created_at' => now(),
            'letter_number' => '001/RT.01/RW.02/XII/2026',
        ])->saveQuietly();

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.index', [
                'sort' => 'date',
                'direction' => 'asc',
            ]))
            ->assertOk()
            ->assertSee('Nomor Surat')
            ->assertSee('001/RT.01/RW.02/XII/2026')
            ->assertSee('Reset')
            ->assertSeeInOrder([
                'Pengajuan lama.',
                'Pengajuan baru.',
            ]);
    }

    public function test_warga_can_filter_letter_requests_by_purpose(): void
    {
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();
        $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus Kartu Keluarga',
        ]);
        $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus surat domisili',
        ]);

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.index', ['search' => 'Kartu Keluarga']))
            ->assertOk()
            ->assertSee('Mengurus Kartu Keluarga')
            ->assertDontSee('Mengurus surat domisili');
    }

    public function test_warga_submission_validates_dynamic_fields_and_required_attachments(): void
    {
        $warga = $this->createWarga();
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Usaha',
            'slug' => 'surat-keterangan-usaha',
            'additional_fields' => [
                ['key' => 'nama_usaha', 'label' => 'Nama Usaha', 'type' => 'text', 'required' => true],
            ],
            'required_attachments' => [
                ['key' => 'foto_ktp', 'label' => 'Foto KTP'],
            ],
        ]);
        $disk = UploadStorage::disk();
        Storage::fake($disk);

        $this->actingAs($warga)
            ->from(route('warga.letter-requests.create'))
            ->post(route('warga.letter-requests.store'), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengurus surat keterangan usaha.',
            ])
            ->assertSessionHasErrors([
                'additional_data.nama_usaha',
                'attachments.foto_ktp',
            ]);

        $this->assertDatabaseMissing('letter_requests', [
            'user_id' => $warga->id,
            'letter_type_id' => $letterType->id,
        ]);

        $this->actingAs($warga)
            ->post(route('warga.letter-requests.store'), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengurus surat keterangan usaha.',
                'additional_data' => ['nama_usaha' => 'Warung Melati'],
                'attachments' => [
                    'foto_ktp' => UploadedFile::fake()->create('ktp.jpg', 10, 'image/jpeg'),
                ],
            ])
            ->assertRedirect(route('warga.letter-requests.index'));

        $letterRequest = LetterRequest::query()->sole();

        $this->assertSame(['nama_usaha' => 'Warung Melati'], $letterRequest->additional_data);
        $this->assertArrayHasKey('foto_ktp', $letterRequest->attachments);
        Storage::disk($disk)->assertExists($letterRequest->attachments['foto_ktp']);
    }

    public function test_warga_can_submit_a_required_attachment_uploaded_directly_to_storage(): void
    {
        $warga = $this->createWarga();
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Usaha',
            'slug' => 'surat-keterangan-usaha',
            'required_attachments' => [
                ['key' => 'foto-ktp', 'label' => 'Foto KTP'],
            ],
        ]);
        $this->fakeS3Disk();
        $fileContents = '%PDF-1.4 sample attachment';

        $uploadResponse = $this->actingAs($warga)
            ->postJson(route('warga.letter-requests.upload-url'), [
                'letter_type_id' => $letterType->id,
                'attachment_key' => 'foto-ktp',
                'mime_type' => 'application/pdf',
                'byte_size' => strlen($fileContents),
            ])
            ->assertOk()
            ->assertJsonStructure(['token', 'url', 'headers', 'expires_at']);

        $temporaryUpload = TemporaryUpload::query()->where('token', $uploadResponse->json('token'))->sole();
        Storage::disk('s3')->put($temporaryUpload->path, $fileContents);

        $this->post(route('warga.letter-requests.store'), [
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus surat keterangan usaha.',
            'uploaded_attachments' => ['foto-ktp' => $temporaryUpload->token],
        ])->assertRedirect(route('warga.letter-requests.index'));

        $letterRequest = LetterRequest::query()->sole();
        $temporaryUpload->refresh();

        $this->assertSame(
            'attachments/'.$warga->id.'/',
            substr($letterRequest->attachments['foto-ktp'], 0, strlen('attachments/'.$warga->id.'/')),
        );
        $this->assertNotNull($temporaryUpload->claimed_at);
        Storage::disk('s3')->assertExists($letterRequest->attachments['foto-ktp']);
    }

    public function test_warga_can_submit_an_image_uploaded_to_the_s3_disk(): void
    {
        $warga = $this->createWarga();
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Usaha',
            'slug' => 'surat-keterangan-usaha',
            'required_attachments' => [
                ['key' => 'foto-ktp', 'label' => 'Foto KTP'],
            ],
        ]);
        $imageContents = $this->pngContents();
        $token = (string) \Illuminate\Support\Str::uuid();
        $temporaryPath = "temporary-uploads/{$warga->id}/{$token}.png";
        $temporaryUpload = TemporaryUpload::create([
            'token' => $token,
            'user_id' => $warga->id,
            'attachment_key' => 'foto-ktp',
            'path' => $temporaryPath,
            'mime_type' => 'image/png',
            'byte_size' => strlen($imageContents),
            'expires_at' => now()->addMinutes(10),
        ]);
        $bucket = 'test-bucket';
        config([
            'filesystems.uploads_disk' => 's3',
            'filesystems.disks.s3.bucket' => $bucket,
        ]);

        $client = \Mockery::mock(S3Client::class);
        $client->shouldReceive('headObject')
            ->once()
            ->with(['Bucket' => $bucket, 'Key' => $temporaryPath])
            ->andReturn(new Result([
                'ContentLength' => strlen($imageContents),
                'ContentType' => 'image/png',
            ]));
        $client->shouldReceive('getObject')
            ->once()
            ->with(['Bucket' => $bucket, 'Key' => $temporaryPath, 'Range' => 'bytes=0-1023'])
            ->andReturn(new Result(['Body' => $imageContents]));
        $client->shouldReceive('getObject')
            ->once()
            ->with(['Bucket' => $bucket, 'Key' => $temporaryPath])
            ->andReturn(new Result(['Body' => $imageContents]));
        $destinationPath = null;
        $client->shouldReceive('putObject')
            ->once()
            ->with(\Mockery::on(function (array $arguments) use ($bucket, $warga, $imageContents, &$destinationPath): bool {
                $key = $arguments['Key'] ?? null;

                if (! is_string($key) || ! preg_match('/^attachments\/'.$warga->id.'\/[0-9a-f-]{36}\.png$/', $key)) {
                    return false;
                }

                $destinationPath = $key;

                return ($arguments['Bucket'] ?? null) === $bucket
                    && ($arguments['Body'] ?? null) === $imageContents
                    && ($arguments['ContentType'] ?? null) === 'image/png'
                    && ! array_key_exists('ACL', $arguments);
            }))
            ->andReturn(new Result);

        $disk = \Mockery::mock(AwsS3V3Adapter::class);
        $disk->shouldReceive('getClient')->once()->andReturn($client);
        $disk->shouldNotReceive('exists');
        $disk->shouldNotReceive('path');
        $disk->shouldNotReceive('copy');
        Storage::shouldReceive('disk')->once()->with('s3')->andReturn($disk);

        $this->actingAs($warga)
            ->post(route('warga.letter-requests.store'), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengurus surat keterangan usaha.',
                'uploaded_attachments' => ['foto-ktp' => $token],
            ])
            ->assertRedirect(route('warga.letter-requests.index'));

        $letterRequest = LetterRequest::query()->sole();
        $this->assertSame(
            $destinationPath,
            $letterRequest->attachments['foto-ktp'],
        );
        $this->assertNotNull($temporaryUpload->fresh()->claimed_at);
    }

    public function test_warga_can_replace_a_required_attachment_with_a_direct_upload(): void
    {
        $warga = $this->createWarga();
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Usaha',
            'slug' => 'surat-keterangan-usaha',
            'required_attachments' => [
                ['key' => 'foto-ktp', 'label' => 'Foto KTP'],
            ],
        ]);
        $oldPath = 'attachments/'.$warga->id.'/old.pdf';
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus surat keterangan usaha.',
            'status' => LetterRequestStatus::Diajukan,
            'attachments' => ['foto-ktp' => $oldPath],
        ]);
        config(['filesystems.default' => 's3']);
        $this->fakeS3Disk();
        Storage::disk('s3')->put($oldPath, '%PDF-1.4 old attachment');
        $fileContents = '%PDF-1.4 replacement attachment';

        $uploadResponse = $this->actingAs($warga)
            ->postJson(route('warga.letter-requests.upload-url'), [
                'letter_type_id' => $letterType->id,
                'letter_request_id' => $letterRequest->id,
                'attachment_key' => 'foto-ktp',
                'mime_type' => 'application/pdf',
                'byte_size' => strlen($fileContents),
            ])
            ->assertOk();

        $temporaryUpload = TemporaryUpload::query()->where('token', $uploadResponse->json('token'))->sole();
        Storage::disk('s3')->put($temporaryUpload->path, $fileContents);

        $this->put(route('warga.letter-requests.update', $letterRequest), [
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus surat keterangan usaha dengan data terbaru.',
            'uploaded_attachments' => ['foto-ktp' => $temporaryUpload->token],
        ])->assertRedirect(route('warga.letter-requests.show', $letterRequest));

        $letterRequest->refresh();

        $this->assertNotSame($oldPath, $letterRequest->attachments['foto-ktp']);
        $this->assertNotNull($temporaryUpload->fresh()->claimed_at);
        Storage::disk('s3')->assertMissing($oldPath);
        Storage::disk('s3')->assertExists($letterRequest->attachments['foto-ktp']);
    }

    public function test_warga_cannot_use_another_wargas_temporary_upload(): void
    {
        $owner = $this->createWarga();
        $otherWarga = $this->createWarga();
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Usaha',
            'slug' => 'surat-keterangan-usaha',
            'required_attachments' => [
                ['key' => 'foto-ktp', 'label' => 'Foto KTP'],
            ],
        ]);
        $this->fakeS3Disk();
        $fileContents = '%PDF-1.4 sample attachment';

        $uploadResponse = $this->actingAs($owner)
            ->postJson(route('warga.letter-requests.upload-url'), [
                'letter_type_id' => $letterType->id,
                'attachment_key' => 'foto-ktp',
                'mime_type' => 'application/pdf',
                'byte_size' => strlen($fileContents),
            ])
            ->assertOk();
        $temporaryUpload = TemporaryUpload::query()->where('token', $uploadResponse->json('token'))->sole();
        Storage::disk('s3')->put($temporaryUpload->path, $fileContents);

        $this->actingAs($otherWarga)
            ->from(route('warga.letter-requests.create'))
            ->post(route('warga.letter-requests.store'), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengurus surat keterangan usaha.',
                'uploaded_attachments' => ['foto-ktp' => $temporaryUpload->token],
            ])
            ->assertSessionHasErrors('uploaded_attachments.foto-ktp');

        $this->assertDatabaseMissing('letter_requests', [
            'user_id' => $otherWarga->id,
            'letter_type_id' => $letterType->id,
        ]);
    }

    public function test_warga_submission_rejects_a_direct_upload_with_a_mismatched_size(): void
    {
        $warga = $this->createWarga();
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Usaha',
            'slug' => 'surat-keterangan-usaha',
            'required_attachments' => [
                ['key' => 'foto-ktp', 'label' => 'Foto KTP'],
            ],
        ]);
        $this->fakeS3Disk();
        $fileContents = '%PDF-1.4 sample attachment';

        $uploadResponse = $this->actingAs($warga)
            ->postJson(route('warga.letter-requests.upload-url'), [
                'letter_type_id' => $letterType->id,
                'attachment_key' => 'foto-ktp',
                'mime_type' => 'application/pdf',
                'byte_size' => strlen($fileContents) + 1,
            ])
            ->assertOk();
        $temporaryUpload = TemporaryUpload::query()->where('token', $uploadResponse->json('token'))->sole();
        Storage::disk('s3')->put($temporaryUpload->path, $fileContents);

        $this->actingAs($warga)
            ->from(route('warga.letter-requests.create'))
            ->post(route('warga.letter-requests.store'), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengurus surat keterangan usaha.',
                'uploaded_attachments' => ['foto-ktp' => $temporaryUpload->token],
            ])
            ->assertSessionHasErrors('attachments.foto-ktp');

        $this->assertDatabaseMissing('letter_requests', [
            'user_id' => $warga->id,
            'letter_type_id' => $letterType->id,
        ]);
        Storage::disk('s3')->assertMissing($temporaryUpload->path);
    }

    public function test_warga_cannot_request_a_signed_upload_for_an_unconfigured_attachment_key(): void
    {
        $warga = $this->createWarga();
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Usaha',
            'slug' => 'surat-keterangan-usaha',
            'required_attachments' => [
                ['key' => 'foto_ktp', 'label' => 'Foto KTP'],
            ],
        ]);

        $this->actingAs($warga)
            ->postJson(route('warga.letter-requests.upload-url'), [
                'letter_type_id' => $letterType->id,
                'attachment_key' => 'lampiran_lain',
                'mime_type' => 'application/pdf',
                'byte_size' => 100,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('attachment_key');

        $this->assertDatabaseCount('temporary_uploads', 0);
    }

    public function test_warga_cannot_submit_an_inactive_letter_type_but_can_edit_its_existing_request(): void
    {
        $warga = $this->createWarga();
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
            'slug' => 'surat-keterangan-domisili',
            'is_active' => false,
        ]);
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.create'))
            ->assertOk()
            ->assertDontSee($letterType->name);

        $this->actingAs($warga)
            ->from(route('warga.letter-requests.create'))
            ->post(route('warga.letter-requests.store'), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengurus surat keterangan domisili.',
            ])
            ->assertSessionHasErrors('letter_type_id');

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.edit', $letterRequest))
            ->assertOk()
            ->assertSee($letterType->name);
    }

    public function test_letter_pdf_template_renders_placeholders_as_escaped_text(): void
    {
        $warga = $this->createWarga();
        $warga->update(['name' => '<script>alert(1)</script>']);
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
            'slug' => 'surat-keterangan-domisili',
            'template_body' => 'Halo {{nama}}, NIK {{nik}}, alamat {{alamat}}, tujuan {{keperluan}}, nomor {{nomor_surat}}, tanggal {{tanggal}}.',
        ]);
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->letter_number = '001/RT.01/RW.02/XII/2026';
        $letterRequest->approved_at = now();
        $letterRequest->save();
        $letterRequest->load(['user', 'letterType']);

        $settings = RtRwSetting::current();
        $images = [
            'logo' => null,
            'signature' => null,
            'stamp' => null,
            'verification_qr' => 'data:image/png;base64,iVBORw0KGgo=',
        ];
        $verificationUrl = 'https://example.test/verifikasi/550e8400-e29b-41d4-a716-446655440000';
        $renderedTemplate = view('letters.template', compact(
            'letterRequest',
            'settings',
            'images',
            'verificationUrl',
        ))->render();

        $this->assertStringContainsString('Halo &lt;script&gt;alert(1)&lt;/script&gt;', $renderedTemplate);
        $this->assertStringContainsString('Mengurus surat keterangan domisili.', $renderedTemplate);
        $this->assertStringNotContainsString('{{nama}}', $renderedTemplate);
    }

    public function test_warga_can_download_approved_letter_pdf_as_attachment_with_safe_filename(): void
    {
        $warga = $this->createWarga();
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $this->createLetterType()->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = LetterRequestStatus::Disetujui;
        $letterRequest->letter_number = '001/RT.01/RW.02/XII/2026';
        $letterRequest->verification_token = '550e8400-e29b-41d4-a716-446655440003';
        $letterRequest->save();

        $response = $this->actingAs($warga)
            ->get(route('warga.letter-requests.pdf', $letterRequest));

        $response->assertDownload('surat-surat-keterangan-domisili-001-rt-01-rw-02-xii-2026.pdf')
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeaderContains('Content-Disposition', 'attachment');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_warga_can_open_approved_letter_pdf_preview_inline(): void
    {
        $warga = $this->createWarga();
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $this->createLetterType()->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = LetterRequestStatus::Disetujui;
        $letterRequest->letter_number = '001/RT.01/RW.02/XII/2026';
        $letterRequest->verification_token = '550e8400-e29b-41d4-a716-446655440004';
        $letterRequest->save();

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.pdf.preview', $letterRequest))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeaderContains('Content-Disposition', 'inline');
    }

    public function test_warga_letter_details_show_separate_preview_and_download_links(): void
    {
        $warga = $this->createWarga();
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $this->createLetterType()->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = LetterRequestStatus::Disetujui;
        $letterRequest->save();

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.show', $letterRequest))
            ->assertOk()
            ->assertSee(route('warga.letter-requests.pdf.preview', $letterRequest), false)
            ->assertSee(route('warga.letter-requests.pdf', $letterRequest), false)
            ->assertSee('download', false)
            ->assertSee('Pratinjau PDF')
            ->assertSee('Unduh PDF');
    }

    public function test_warga_cannot_download_another_wargas_letter_pdf(): void
    {
        $owner = $this->createWarga();
        $otherWarga = $this->createWarga();
        $letterRequest = $owner->letterRequests()->create([
            'letter_type_id' => $this->createLetterType()->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = LetterRequestStatus::Disetujui;
        $letterRequest->save();

        $this->actingAs($otherWarga)
            ->get(route('warga.letter-requests.pdf', $letterRequest))
            ->assertForbidden();
    }

    public function test_warga_cannot_download_letter_pdf_before_approval(): void
    {
        $warga = $this->createWarga();
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $this->createLetterType()->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.pdf', $letterRequest))
            ->assertForbidden();
    }

    public function test_warga_submission_stores_attachment_and_initial_status_log(): void
    {
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();
        $disk = UploadStorage::disk();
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

        $this->assertSame(LetterRequestStatus::Diajukan, $letterRequest->status);
        $this->assertDatabaseHas('request_logs', [
            'letter_request_id' => $letterRequest->id,
            'user_id' => $warga->id,
            'status' => LetterRequestStatus::Diajukan->value,
        ]);
        Storage::disk($disk)->assertExists($letterRequest->attachment);

        Log::shouldNotHaveReceived('warning', [
            'Warga letter request attachment diagnostics',
            \Mockery::any(),
        ]);
    }

    public function test_warga_can_fix_and_resubmit_a_request_that_needs_revision(): void
    {
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = LetterRequestStatus::PerluPerbaikan;
        $letterRequest->admin_note = 'Lampiran KTP tidak terbaca.';
        $letterRequest->save();

        $this->actingAs($warga)
            ->put(route('warga.letter-requests.update', $letterRequest), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengurus surat keterangan domisili dengan lampiran yang diperbaiki.',
            ])
            ->assertRedirect(route('warga.letter-requests.show', $letterRequest));

        $letterRequest->refresh();

        $this->assertSame(LetterRequestStatus::Diajukan, $letterRequest->status);
        $this->assertNull($letterRequest->admin_note);
        $this->assertDatabaseHas('request_logs', [
            'letter_request_id' => $letterRequest->id,
            'user_id' => $warga->id,
            'status' => LetterRequestStatus::Diajukan->value,
            'note' => 'Pengajuan diperbaiki dan dikirim ulang oleh warga.',
        ]);
    }

    public function test_warga_cannot_edit_a_request_while_it_is_in_review(): void
    {
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = LetterRequestStatus::SedangDitinjau;
        $letterRequest->save();

        $this->actingAs($warga)
            ->put(route('warga.letter-requests.update', $letterRequest), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengubah pengajuan saat sedang ditinjau.',
            ])
            ->assertForbidden();

        $this->assertSame(
            LetterRequestStatus::SedangDitinjau,
            $letterRequest->fresh()->status,
        );
    }

    #[DataProvider('cancellableStatuses')]
    public function test_warga_can_cancel_a_request_in_an_allowed_status(
        LetterRequestStatus $status,
    ): void {
        $warga = $this->createWarga();
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $this->createLetterType()->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = $status;
        $letterRequest->save();

        $this->actingAs($warga)
            ->patch(route('warga.letter-requests.cancel', $letterRequest))
            ->assertRedirect(route('warga.letter-requests.index'))
            ->assertSessionHas('success');

        $this->assertSame(LetterRequestStatus::Dibatalkan, $letterRequest->fresh()->status);
        $this->assertDatabaseHas('request_logs', [
            'letter_request_id' => $letterRequest->id,
            'user_id' => $warga->id,
            'status' => LetterRequestStatus::Dibatalkan->value,
        ]);
    }

    public function test_warga_cannot_cancel_a_request_while_it_is_in_review(): void
    {
        $warga = $this->createWarga();
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $this->createLetterType()->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = LetterRequestStatus::SedangDitinjau;
        $letterRequest->save();

        $this->actingAs($warga)
            ->patch(route('warga.letter-requests.cancel', $letterRequest))
            ->assertForbidden();

        $this->assertSame(
            LetterRequestStatus::SedangDitinjau,
            $letterRequest->fresh()->status,
        );
    }

    #[DataProvider('nonCancellableProcessedStatuses')]
    public function test_warga_cannot_cancel_a_request_after_admin_decision(
        LetterRequestStatus $status,
    ): void {
        $warga = $this->createWarga();
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $this->createLetterType()->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = $status;
        $letterRequest->save();

        $this->actingAs($warga)
            ->patch(route('warga.letter-requests.cancel', $letterRequest))
            ->assertForbidden();

        $this->assertSame($status, $letterRequest->fresh()->status);
    }

    public function test_warga_detail_displays_status_history_with_actor_and_note(): void
    {
        $warga = $this->createWarga();
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $this->createLetterType()->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = LetterRequestStatus::PerluPerbaikan;
        $letterRequest->save();
        $letterRequest->requestLogs()->forceCreate([
            'user_id' => $admin->id,
            'status' => LetterRequestStatus::PerluPerbaikan,
            'note' => 'Lampiran KTP tidak terbaca.',
        ]);

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.show', $letterRequest))
            ->assertOk()
            ->assertSee('Perlu Perbaikan')
            ->assertSee('Lampiran KTP tidak terbaca.')
            ->assertSee($admin->name);
    }

    public static function cancellableStatuses(): array
    {
        return [
            'diajukan' => [LetterRequestStatus::Diajukan],
            'perlu perbaikan' => [LetterRequestStatus::PerluPerbaikan],
        ];
    }

    public static function nonCancellableProcessedStatuses(): array
    {
        return [
            'disetujui' => [LetterRequestStatus::Disetujui],
            'ditolak' => [LetterRequestStatus::Ditolak],
        ];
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
            'status' => LetterRequestStatus::Diajukan->value,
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
            'status' => LetterRequestStatus::Diajukan,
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
            'status' => LetterRequestStatus::Diajukan,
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
        $disk = UploadStorage::disk();
        Storage::fake($disk);
        Storage::disk($disk)->put($letterRequest->attachment, '%PDF-1.4 sample attachment');

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.attachment', $letterRequest))
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private');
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
        $disk = UploadStorage::disk();
        Storage::fake($disk);
        Storage::disk($disk)->put($letterRequest->attachment, '%PDF-1.4 sample attachment');

        $this->actingAs($otherWarga)
            ->get(route('warga.letter-requests.attachment', $letterRequest))
            ->assertForbidden();
    }

    public function test_warga_cannot_view_another_wargas_letter_request(): void
    {
        $owner = $this->createWarga();
        $otherWarga = $this->createWarga();
        $letterRequest = $owner->letterRequests()->create([
            'letter_type_id' => $this->createLetterType()->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);

        $this->actingAs($otherWarga)
            ->get(route('warga.letter-requests.show', $letterRequest))
            ->assertForbidden();
    }

    public function test_warga_cannot_update_another_wargas_letter_request(): void
    {
        $owner = $this->createWarga();
        $otherWarga = $this->createWarga();
        $letterType = $this->createLetterType();
        $letterRequest = $owner->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
            'status' => LetterRequestStatus::Diajukan,
        ]);

        $this->actingAs($otherWarga)
            ->put(route('warga.letter-requests.update', $letterRequest), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengubah pengajuan warga lain.',
            ])
            ->assertForbidden();

        $this->assertSame(
            'Mengurus surat keterangan domisili.',
            $letterRequest->fresh()->purpose,
        );
    }

    private function createWarga(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_WARGA,
            'nik' => fake()->unique()->numerify('320101010101####'),
            'no_hp' => '6281234567890',
            'alamat' => 'Jl. Contoh No. 1',
            'rt' => '001',
            'rw' => '002',
        ]);
    }

    private function fakeS3Disk(): void
    {
        config(['filesystems.disks.s3.bucket' => 'test-bucket']);
        Storage::fake('s3');
    }

    private function pngContents(): string
    {
        return (string) base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
            true,
        );
    }

    private function createLetterType(): LetterType
    {
        return LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
    }
}

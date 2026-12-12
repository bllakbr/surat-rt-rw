<?php

namespace Tests\Feature\Warga;

use App\Enums\LetterRequestStatus;
use App\Models\LetterType;
use App\Models\RtRwSetting;
use App\Models\TemporaryUpload;
use App\Models\User;
use App\Services\UploadStorage;
use DateTimeInterface;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use InvalidArgumentException;
use Tests\TestCase;

class LocalUploadTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication(): Application
    {
        $environmentKeys = ['APP_ENV', 'UPLOADS_DISK'];
        $original = [];

        foreach ($environmentKeys as $key) {
            $original[$key] = [
                'value' => getenv($key),
                'env' => $_ENV[$key] ?? null,
                'has_env' => array_key_exists($key, $_ENV),
                'server' => $_SERVER[$key] ?? null,
                'has_server' => array_key_exists($key, $_SERVER),
            ];
        }

        putenv('APP_ENV=local');
        putenv('UPLOADS_DISK=local_private');
        $_ENV['APP_ENV'] = 'local';
        $_ENV['UPLOADS_DISK'] = 'local_private';
        $_SERVER['APP_ENV'] = 'local';
        $_SERVER['UPLOADS_DISK'] = 'local_private';

        try {
            return parent::createApplication();
        } finally {
            foreach ($original as $key => $values) {
                if ($values['value'] === false) {
                    putenv($key);
                } else {
                    putenv($key.'='.$values['value']);
                }

                if ($values['has_env']) {
                    $_ENV[$key] = $values['env'];
                } else {
                    unset($_ENV[$key]);
                }

                if ($values['has_server']) {
                    $_SERVER[$key] = $values['server'];
                } else {
                    unset($_SERVER[$key]);
                }
            }
        }
    }

    public function test_local_upload_is_promoted_and_visible_in_the_request(): void
    {
        $this->fakeLocalDisk();
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();
        $contents = '%PDF-1.4 local attachment';
        $upload = $this->createTemporaryUpload($warga, $letterType, $contents);

        $this->putRaw($upload['url'], $contents)
            ->assertNoContent();

        $this->actingAs($warga)
            ->call('POST', route('warga.letter-requests.store'), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengurus surat keterangan usaha.',
                'uploaded_attachments' => ['foto-ktp' => $upload['record']->token],
            ], [], [], [
                'HTTP_ACCEPT' => 'text/html',
                'HTTP_SEC_FETCH_SITE' => 'same-origin',
            ])
            ->assertRedirect(route('warga.letter-requests.index'));

        $letterRequest = $warga->letterRequests()->sole();
        $attachmentPath = $letterRequest->attachments['foto-ktp'];

        Storage::disk('local_private')->assertExists($attachmentPath);

        $attachmentResponse = $this->actingAs($warga)
            ->get(route('warga.letter-requests.attachment', [$letterRequest, 'foto-ktp']))
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private');

        $this->assertSame(
            $contents,
            Storage::disk('local_private')->get($attachmentPath),
        );
    }

    public function test_local_upload_returns_422_for_content_that_does_not_match_its_mime_type(): void
    {
        $this->fakeLocalDisk();
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();
        $contents = 'plain text, not a PDF';
        $upload = $this->createTemporaryUpload($warga, $letterType, $contents);

        $this->putRaw($upload['url'], $contents)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        Storage::disk('local_private')->assertMissing($upload['record']->path);
    }

    public function test_local_upload_returns_422_for_files_over_two_megabytes(): void
    {
        $this->fakeLocalDisk();
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();
        $upload = $this->createTemporaryUpload($warga, $letterType, '%PDF-1.4');
        $contents = str_repeat('x', 2_097_153);

        $this->putRaw($upload['url'], $contents)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Ukuran file maksimal 2 MB.');

        Storage::disk('local_private')->assertMissing($upload['record']->path);
    }

    public function test_local_upload_rejects_requests_without_a_valid_signature(): void
    {
        $this->fakeLocalDisk();
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();
        $upload = $this->createTemporaryUpload($warga, $letterType, '%PDF-1.4');
        $unsignedUrl = route('local-uploads.store', ['token' => $upload['record']->token]);

        $this->putRaw($unsignedUrl, '%PDF-1.4')
            ->assertForbidden();
    }

    public function test_local_upload_rejects_expired_signed_urls(): void
    {
        $this->fakeLocalDisk();
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();
        $upload = $this->createTemporaryUpload($warga, $letterType, '%PDF-1.4');

        $this->travel(11)->minutes();

        $this->putRaw($upload['url'], '%PDF-1.4')
            ->assertForbidden();
    }

    public function test_local_upload_rejects_a_different_authenticated_owner(): void
    {
        $this->fakeLocalDisk();
        $owner = $this->createWarga();
        $otherWarga = $this->createWarga();
        $letterType = $this->createLetterType();
        $upload = $this->createTemporaryUpload($owner, $letterType, '%PDF-1.4');

        $this->actingAs($otherWarga);
        $this->putRaw($upload['url'], '%PDF-1.4')
            ->assertForbidden();
    }

    public function test_local_upload_rejects_a_path_that_does_not_match_its_metadata(): void
    {
        $this->fakeLocalDisk();
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();
        $upload = $this->createTemporaryUpload($warga, $letterType, '%PDF-1.4');
        $upload['record']->update([
            'path' => "temporary-uploads/{$warga->id}/different.pdf",
        ]);

        $this->putRaw($upload['url'], '%PDF-1.4')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');
    }

    public function test_local_upload_route_keeps_verification_and_role_middleware(): void
    {
        $this->fakeLocalDisk();
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();
        $upload = $this->createTemporaryUpload($warga, $letterType, '%PDF-1.4');
        $unverifiedWarga = User::factory()->pendingVerification()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->postUploadUrl($unverifiedWarga, [
            'letter_type_id' => $letterType->id,
            'attachment_key' => 'foto-ktp',
            'mime_type' => 'application/pdf',
            'byte_size' => 8,
        ])
            ->assertForbidden();

        $this->actingAs($unverifiedWarga);
        $this->putRaw($upload['url'], '%PDF-1.4')
            ->assertForbidden();

        $this->actingAs($admin);
        $this->putRaw($upload['url'], '%PDF-1.4')
            ->assertForbidden();
    }

    public function test_local_profile_ktp_can_be_opened_by_an_admin_through_a_signed_url(): void
    {
        $this->fakeLocalDisk();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $resident = $this->createWarga();
        RtRwSetting::create($this->settingsData());
        $pngContents = $this->pngContents();

        $this->actingAs($resident)->call(
            'PATCH',
            route('profile.update'),
            [
                'name' => $resident->name,
                'email' => $resident->email,
                'nik' => $resident->nik,
                'no_hp' => $resident->no_hp,
                'alamat' => $resident->alamat,
                'rt' => $resident->rt,
                'rw' => $resident->rw,
            ],
            [],
            ['ktp' => UploadedFile::fake()->createWithContent('ktp.png', $pngContents)],
            ['HTTP_SEC_FETCH_SITE' => 'same-origin'],
        )->assertRedirect(route('profile.edit'));

        $resident->refresh();
        Storage::disk('local_private')->assertExists($resident->ktp_path);

        $adminResponse = $this->actingAs($admin)
            ->get(route('admin.warga.show', $resident))
            ->assertOk();
        $ktpUrl = $adminResponse->viewData('ktpUrl');

        $this->actingAs($admin)
            ->get($ktpUrl)
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private');
    }

    public function test_local_rt_rw_assets_are_saved_and_used_by_pdf_preview(): void
    {
        $this->fakeLocalDisk();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $warga = $this->createWarga();
        $pngContents = $this->pngContents();

        $this->actingAs($admin)->call(
            'PUT',
            route('admin.settings.update'),
            $this->settingsData(),
            [],
            ['logo' => UploadedFile::fake()->createWithContent('logo.png', $pngContents)],
            ['HTTP_SEC_FETCH_SITE' => 'same-origin'],
        )->assertRedirect(route('admin.settings.edit'));

        $settings = RtRwSetting::query()->sole();
        Storage::disk('local_private')->assertExists($settings->logo_path);

        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
            'template_body' => 'Warga RT {{rt}} RW {{rw}} di Kelurahan {{kelurahan}}.',
        ]);
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus administrasi domisili.',
        ]);
        $letterRequest->status = LetterRequestStatus::Disetujui;
        $letterRequest->letter_number = '001/RT.01/RW.02/XII/2026';
        $letterRequest->approved_at = now();
        $letterRequest->save();

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.pdf.preview', $letterRequest))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private');
    }

    public function test_non_local_environment_rejects_the_local_upload_disk(): void
    {
        config([
            'app.env' => 'production',
            'filesystems.uploads_disk' => 'local_private',
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'UPLOADS_DISK selain s3 hanya diizinkan saat APP_ENV=local.',
        );

        UploadStorage::assertSafeConfiguration();
    }

    private function fakeLocalDisk(): void
    {
        Storage::fake('local_private');
        Storage::disk('local_private')->buildTemporaryUploadUrlsUsing(
            fn (string $path, DateTimeInterface $expiration, array $options): array => UploadStorage::localTemporaryUploadUrl(
                $path,
                $expiration,
                $options,
            ),
        );
    }

    /**
     * @return array{record: TemporaryUpload, url: string}
     */
    private function createTemporaryUpload(User $warga, LetterType $letterType, string $contents): array
    {
        $this->actingAs($warga);

        $response = $this->postUploadUrl($warga, [
            'letter_type_id' => $letterType->id,
            'attachment_key' => 'foto-ktp',
            'mime_type' => 'application/pdf',
            'byte_size' => strlen($contents),
        ]);
        $response->assertOk();

        return [
            'record' => TemporaryUpload::query()->where('token', $response->json('token'))->sole(),
            'url' => $response->json('url'),
        ];
    }

    private function putRaw(string $url, string $contents): TestResponse
    {
        return $this->call('PUT', $url, [], [], [], [
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'application/pdf',
            'CONTENT_LENGTH' => (string) strlen($contents),
        ], $contents);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function postUploadUrl(User $user, array $data): TestResponse
    {
        return $this->actingAs($user)->call(
            'POST',
            route('warga.letter-requests.upload-url'),
            [],
            [],
            [],
            [
                'HTTP_ACCEPT' => 'application/json',
                'CONTENT_TYPE' => 'application/json',
                'HTTP_SEC_FETCH_SITE' => 'same-origin',
            ],
            json_encode($data, JSON_THROW_ON_ERROR),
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

    private function createLetterType(): LetterType
    {
        return LetterType::create([
            'name' => 'Surat Keterangan Usaha',
            'required_attachments' => [
                ['key' => 'foto-ktp', 'label' => 'Foto KTP'],
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function settingsData(): array
    {
        return [
            'rt_name' => '01',
            'rw_name' => '02',
            'kelurahan' => 'Sejahtera',
            'kecamatan' => 'Makmur',
            'kota' => 'Bandung',
            'provinsi' => 'Jawa Barat',
            'secretariat_address' => 'Jl. Sekretariat No. 1',
            'postal_code' => '40111',
            'whatsapp' => '081234567890',
            'service_hours' => 'Senin–Jumat, 08.00–16.00 WIB',
            'rt_signer_name' => 'Ahmad',
            'rt_signer_position' => 'Ketua RT',
            'rw_signer_name' => null,
            'rw_signer_position' => null,
            'letter_number_format' => RtRwSetting::DEFAULT_LETTER_NUMBER_FORMAT,
        ];
    }

    private function pngContents(): string
    {
        return (string) base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
            true,
        );
    }
}

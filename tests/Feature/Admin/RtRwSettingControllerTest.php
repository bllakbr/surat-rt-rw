<?php

namespace Tests\Feature\Admin;

use App\Enums\LetterRequestStatus;
use App\Models\LetterType;
use App\Models\RtRwSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RtRwSettingControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_warga_cannot_open_rt_rw_settings(): void
    {
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
        ]);

        $this->actingAs($warga)
            ->get(route('admin.settings.edit'))
            ->assertForbidden();
    }

    public function test_admin_can_save_rt_rw_settings_and_images_to_s3(): void
    {
        Storage::fake('s3');
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $settings = RtRwSetting::create($this->settingsData());
        $settings->signature_path = 'rt-rw/settings/old-signature.png';
        $settings->save();
        Storage::disk('s3')->put($settings->signature_path, $this->pngContents());

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                ...$this->settingsData([
                    'rt_name' => '05',
                    'rw_name' => '02',
                    'rt_signer_name' => 'Budi Santoso',
                    'rw_signer_name' => 'Siti Aminah',
                    'rw_signer_position' => 'Ketua RW',
                ]),
                'signature' => UploadedFile::fake()->createWithContent('signature.png', $this->pngContents()),
                'stamp' => UploadedFile::fake()->createWithContent('stamp.png', $this->pngContents()),
                'logo' => UploadedFile::fake()->createWithContent('logo.png', $this->pngContents()),
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('success');

        $settings->refresh();

        $this->assertSame('05', $settings->rt_name);
        $this->assertSame('02', $settings->rw_name);
        $this->assertSame('Budi Santoso', $settings->rt_signer_name);
        $this->assertSame('Siti Aminah', $settings->rw_signer_name);
        $this->assertSame('Senin–Jumat, 08.00–16.00 WIB', $settings->service_hours);
        Storage::disk('s3')->assertMissing('rt-rw/settings/old-signature.png');
        Storage::disk('s3')->assertExists($settings->signature_path);
        Storage::disk('s3')->assertExists($settings->stamp_path);
        Storage::disk('s3')->assertExists($settings->logo_path);
    }

    public function test_rt_rw_settings_reject_invalid_image_type_and_size(): void
    {
        Storage::fake('s3');
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), [
                ...$this->settingsData(),
                'signature' => UploadedFile::fake()->create('signature.jpg', 3000, 'image/jpeg'),
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHasErrors('signature');

        $this->assertDatabaseMissing('rt_rw_settings', [
            'id' => 1,
        ]);
    }

    public function test_rt_rw_settings_reject_unknown_number_format_token(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), [
                ...$this->settingsData([
                    'letter_number_format' => '{urut:3}/RT.{rt}/{kode}/{tahun}',
                ]),
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHasErrors('letter_number_format');
    }

    public function test_pdf_uses_rt_rw_settings_and_external_images(): void
    {
        Storage::fake('s3');
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
            'rt' => '005',
            'rw' => '002',
        ]);
        $settings = RtRwSetting::create($this->settingsData([
            'rt_name' => '05',
            'rw_name' => '02',
        ]));
        $settings->logo_path = 'rt-rw/settings/logo.png';
        $settings->signature_path = 'rt-rw/settings/signature.png';
        $settings->stamp_path = 'rt-rw/settings/stamp.png';
        $settings->save();
        Storage::disk('s3')->put($settings->logo_path, $this->pngContents());
        Storage::disk('s3')->put($settings->signature_path, $this->pngContents());
        Storage::disk('s3')->put($settings->stamp_path, $this->pngContents());

        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
            'template_body' => 'Warga RT {{rt}} RW {{rw}} di Kelurahan {{kelurahan}}.',
        ]);
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus administrasi domisili.',
        ]);
        $letterRequest->status = LetterRequestStatus::Disetujui;
        $letterRequest->letter_number = '001/RT.05/RW.02/XII/2026';
        $letterRequest->approved_at = now();
        $letterRequest->verification_token = '550e8400-e29b-41d4-a716-446655440005';
        $letterRequest->save();

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.pdf', $letterRequest))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function settingsData(array $overrides = []): array
    {
        return [
            'rt_name' => '01',
            'rw_name' => '01',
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
            ...$overrides,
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

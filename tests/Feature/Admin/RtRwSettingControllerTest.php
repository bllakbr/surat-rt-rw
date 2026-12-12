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
                    'rt_name' => RtRwSetting::RT_NAME,
                    'rw_name' => RtRwSetting::RW_NAME,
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

        $this->assertSame(RtRwSetting::RT_NAME, $settings->rt_name);
        $this->assertSame(RtRwSetting::RW_NAME, $settings->rw_name);
        $this->assertSame('Budi Santoso', $settings->rt_signer_name);
        $this->assertSame('Siti Aminah', $settings->rw_signer_name);
        $this->assertSame('Senin–Jumat, 08.00–16.00 WIB', $settings->service_hours);
        Storage::disk('s3')->assertMissing('rt-rw/settings/old-signature.png');
        Storage::disk('s3')->assertExists($settings->signature_path);
        Storage::disk('s3')->assertExists($settings->stamp_path);
        Storage::disk('s3')->assertExists($settings->logo_path);
    }

    public function test_admin_can_save_settings_without_replacing_existing_asset_files(): void
    {
        Storage::fake('s3');
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $settings = RtRwSetting::create($this->settingsData());
        $settings->signature_path = 'rt-rw/settings/current-signature.png';
        $settings->stamp_path = 'rt-rw/settings/current-stamp.png';
        $settings->logo_path = 'rt-rw/settings/current-logo.png';
        $settings->save();
        Storage::disk('s3')->put($settings->signature_path, $this->pngContents());
        Storage::disk('s3')->put($settings->stamp_path, $this->pngContents());
        Storage::disk('s3')->put($settings->logo_path, $this->pngContents());

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->settingsData([
                'rt_name' => '05',
            ]))
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('success');

        $settings->refresh();

        $this->assertSame('rt-rw/settings/current-signature.png', $settings->signature_path);
        $this->assertSame('rt-rw/settings/current-stamp.png', $settings->stamp_path);
        $this->assertSame('rt-rw/settings/current-logo.png', $settings->logo_path);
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

    public function test_rt_rw_settings_reject_image_over_two_megabytes(): void
    {
        Storage::fake('s3');
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), [
                ...$this->settingsData(),
                'signature' => UploadedFile::fake()->image('signature.png')->size(2049),
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHasErrors('signature');
    }

    public function test_failed_settings_validation_keeps_old_text_values_in_the_form(): void
    {
        Storage::fake('s3');
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $settings = RtRwSetting::create($this->settingsData());
        $settings->signature_path = 'rt-rw/settings/retained-signature.png';
        $settings->save();
        Storage::disk('s3')->put($settings->signature_path, $this->pngContents());

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), [
                ...$this->settingsData([
                    'rt_name' => '77',
                ]),
                'signature' => UploadedFile::fake()->create('signature.jpg', 10, 'image/jpeg'),
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHasErrors('signature');

        $this->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('RT 005 / RW 004')
            ->assertDontSee('value="77"', false);

        $this->assertSame(
            'rt-rw/settings/retained-signature.png',
            $settings->refresh()->signature_path,
        );
        Storage::disk('s3')->assertExists($settings->signature_path);
    }

    public function test_admin_cannot_change_fixed_rt_rw_numbers(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $settings = RtRwSetting::create($this->settingsData());

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), $this->settingsData([
                'rt_name' => '001',
                'rw_name' => '002',
            ]))
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('success');

        $this->assertSame(RtRwSetting::RT_NAME, $settings->refresh()->rt_name);
        $this->assertSame(RtRwSetting::RW_NAME, $settings->rw_name);
    }

    public function test_settings_form_groups_fields_and_uses_styled_indonesian_asset_inputs(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Identitas RT/RW')
            ->assertSee('RT 005 / RW 004')
            ->assertDontSee('name="rt_name"', false)
            ->assertDontSee('name="rw_name"', false)
            ->assertSee('Layanan')
            ->assertSee('Penandatangan')
            ->assertSee('Aset Surat')
            ->assertSee('Penomoran')
            ->assertSee('Pilih file')
            ->assertDontSee('Choose File')
            ->assertDontSee('No file chosen');
    }

    public function test_settings_form_previews_example_number_without_incrementing_counter(): void
    {
        $this->travelTo('2026-12-11 10:00:00');
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        RtRwSetting::create($this->settingsData([
            'rt_name' => RtRwSetting::RT_NAME,
            'rw_name' => RtRwSetting::RW_NAME,
            'letter_number_format' => '{urut:4}/RT.{rt}/RW.{rw}/{bulan_romawi}/{tahun}',
        ]));

        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('0001/RT.005/RW.004/XII/2026');

        $this->assertDatabaseMissing('letter_number_counters', [
            'year' => 2026,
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

    public function test_settings_form_marks_unknown_number_tokens_after_validation_fails(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), [
                ...$this->settingsData([
                    'letter_number_format' => '{urut}/{kode}/{tahun}',
                ]),
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHasErrors('letter_number_format');

        $this->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Token tidak dikenal')
            ->assertSee('{kode}');
    }

    public function test_settings_form_shows_empty_number_format_preview_after_validation_fails(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), [
                ...$this->settingsData([
                    'letter_number_format' => '',
                ]),
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHasErrors('letter_number_format');

        $this->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Format belum diisi');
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
            'rw' => '004',
        ]);
        $settings = RtRwSetting::create($this->settingsData([
            'rt_name' => RtRwSetting::RT_NAME,
            'rw_name' => RtRwSetting::RW_NAME,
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
        $letterRequest->letter_number = '001/RT.005/RW.004/XII/2026';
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
            'rt_name' => RtRwSetting::RT_NAME,
            'rw_name' => RtRwSetting::RW_NAME,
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

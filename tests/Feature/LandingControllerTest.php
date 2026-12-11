<?php

namespace Tests\Feature;

use App\Models\LetterType;
use App\Models\RtRwSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_landing_page_shows_current_settings_and_active_letter_requirements(): void
    {
        $this->createSettings();
        LetterType::create([
            'name' => 'Surat Keterangan Domisili',
            'slug' => 'surat-keterangan-domisili',
            'description' => 'Menerangkan alamat tinggal warga.',
            'required_attachments' => [
                ['key' => 'foto_ktp', 'label' => 'Foto KTP'],
                ['key' => 'foto_kk', 'label' => 'Foto Kartu Keluarga'],
            ],
            'additional_fields' => [
                ['key' => 'lama_tinggal', 'label' => 'Lama Tinggal', 'type' => 'text', 'required' => true],
            ],
        ]);
        LetterType::create([
            'name' => 'Surat Tidak Aktif',
            'slug' => 'surat-tidak-aktif',
            'is_active' => false,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Urus Surat Pengantar RT/RW')
            ->assertSee('RT 005 / RW 002')
            ->assertSee('Kelurahan Sejahtera')
            ->assertSee('Surat Keterangan Domisili')
            ->assertSee('Foto Kartu Keluarga')
            ->assertSee('Lama Tinggal')
            ->assertSee('Senin–Jumat, 08.00–16.00 WIB')
            ->assertSee('https://wa.me/628123456789', false)
            ->assertSee('Ajukan kapan saja. Permohonan diproses maksimal 1×24 jam kerja.')
            ->assertSee('Cek Keaslian Surat')
            ->assertSee('Pertanyaan Umum')
            ->assertSee('name="description"', false)
            ->assertSee('property="og:title"', false)
            ->assertDontSee('Surat Tidak Aktif')
            ->assertDontSee('24/7')
            ->assertDontSee('Aman, Cepat & Terpercaya');
    }

    public function test_guest_landing_page_uses_login_cta_and_consistent_auth_labels(): void
    {
        $this->createSettings();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('href="'.route('register').'"', false)
            ->assertSee('>Masuk<', false)
            ->assertSee('>Daftar<', false);
    }

    public function test_warga_landing_page_links_directly_to_letter_request_form(): void
    {
        $this->createSettings();
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
        ]);

        $this->actingAs($warga)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('warga.letter-requests.create').'"', false)
            ->assertSee('Ajukan Surat Sekarang');
    }

    private function createSettings(): RtRwSetting
    {
        return RtRwSetting::create([
            'id' => 1,
            'rt_name' => '005',
            'rw_name' => '002',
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
            'letter_number_format' => RtRwSetting::DEFAULT_LETTER_NUMBER_FORMAT,
        ]);
    }
}

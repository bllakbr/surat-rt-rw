<?php

namespace Tests\Feature;

use App\Enums\UserVerificationStatus;
use App\Models\LetterType;
use App\Models\RtRwSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LandingControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_landing_page_shows_current_settings_and_active_letter_requirements(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 11, 10, 0, 0, 'Asia/Jakarta'));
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
            ->assertSee('Butuh surat apa')
            ->assertSee('hari ini?')
            ->assertSee('RT 005 / RW 002')
            ->assertSee('Kelurahan Sejahtera')
            ->assertSee('Surat Keterangan Domisili')
            ->assertSee('Foto Kartu Keluarga')
            ->assertSee('Lama Tinggal')
            ->assertSee('Senin–Jumat, 08.00–16.00 WIB')
            ->assertSee('https://wa.me/628123456789', false)
            ->assertSee('+62 812-3456-7890')
            ->assertSee('Chat via WhatsApp')
            ->assertSee('Buka sekarang')
            ->assertSee('Cari jenis surat')
            ->assertSee('Masuk untuk mengajukan')
            ->assertSee('id="letter-requirements-dialog"', false)
            ->assertSee('aria-haspopup="dialog"', false)
            ->assertSee('aria-label="Lihat syarat Surat Keterangan Domisili"', false)
            ->assertSee('Dokumen wajib')
            ->assertSee('Data tambahan wajib')
            ->assertSee('Tidak ada data tambahan')
            ->assertSee('next=', false)
            ->assertSee('Pengajuan diproses pada jam layanan')
            ->assertSee('verifikasi oleh pengurus')
            ->assertSee('Cek Keaslian Surat')
            ->assertSee('Pertanyaan Umum')
            ->assertSee('Jenis Surat')
            ->assertSee('Cara Kerja')
            ->assertSee('Tautan cepat')
            ->assertSee('Informasi Hukum')
            ->assertSee('Masuk atau daftar untuk mengajukan surat')
            ->assertDontSee('Masuk atau daftar untuk melanjutkan.')
            ->assertSee('aria-label="Kembali ke atas"', false)
            ->assertSee('name="description"', false)
            ->assertSee('property="og:title"', false)
            ->assertDontSee('Surat Tidak Aktif')
            ->assertDontSee('2 menit')
            ->assertDontSee('Real-time')
            ->assertDontSee('1×24')
            ->assertDontSee('±')
            ->assertDontSee('selalu mengikuti sistem')
            ->assertDontSee('layanan ditampilkan')
            ->assertDontSee('24/7')
            ->assertDontSee('Aman, Cepat & Terpercaya');
    }

    public function test_guest_landing_page_uses_login_cta_and_consistent_auth_labels(): void
    {
        $this->createSettings();
        $this->createLetterType(1);

        $response = $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('href="'.route('register').'"', false)
            ->assertSee('data-landing-hero-register', false)
            ->assertSee('data-landing-hero-login', false)
            ->assertSee('data-guest-letter-info', false)
            ->assertSee('data-mobile-login', false)
            ->assertSee('>Masuk<', false)
            ->assertSee('>Daftar<', false)
            ->assertSee('Masuk untuk mengajukan')
            ->assertDontSee('href="'.route('warga.letter-requests.create').'"', false);

        $content = $response->getContent();
        $this->assertIsString($content);
        preg_match('/<nav id="mobile-navigation".*?<\/nav>/s', $content, $mobileNavigation);
        $this->assertCount(1, $mobileNavigation);
        $this->assertStringContainsString('href="'.route('login').'"', $mobileNavigation[0]);
        $this->assertStringContainsString('href="'.route('register').'"', $mobileNavigation[0]);
        $this->assertStringNotContainsString('Ajukan Surat', $mobileNavigation[0]);
        $this->assertStringContainsString('x-bind:aria-expanded="open.toString()"', $content);
        $this->assertStringContainsString('x-on:keydown.escape.window="open = false"', $content);
        $this->assertStringContainsString('aria-controls="mobile-navigation"', $content);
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
            ->assertSee('Ajukan Surat');
    }

    public function test_landing_cta_matches_every_warga_verification_status(): void
    {
        $this->createSettings();

        foreach (UserVerificationStatus::cases() as $status) {
            [$destination, $label] = match ($status) {
                UserVerificationStatus::BelumLengkap => [route('profile.edit'), 'Lengkapi Profil'],
                UserVerificationStatus::MenungguVerifikasi => [route('profile.edit'), 'Menunggu Verifikasi'],
                UserVerificationStatus::Terverifikasi => [route('warga.letter-requests.create'), 'Ajukan Surat'],
                UserVerificationStatus::Ditolak => [route('profile.edit'), 'Perbaiki Profil'],
            };
            $warga = User::factory()->create([
                'verification_status' => $status,
            ]);

            $response = $this->actingAs($warga)
                ->get(route('home'))
                ->assertOk()
                ->assertSee('href="'.$destination.'"', false)
                ->assertSee($label);

            if ($status !== UserVerificationStatus::Terverifikasi) {
                $response->assertDontSee('href="'.route('warga.letter-requests.create').'"', false);
            }
        }
    }

    public function test_admin_landing_cta_opens_the_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('dashboard').'"', false)
            ->assertSee('Buka Dashboard');
    }

    public function test_landing_page_hides_empty_optional_identity_and_contact_values(): void
    {
        RtRwSetting::create([
            'id' => 1,
            'rt_name' => '-',
            'rw_name' => '-',
            'kelurahan' => '-',
            'kecamatan' => '-',
            'kota' => '-',
            'provinsi' => '-',
            'secretariat_address' => '-',
            'postal_code' => '-',
            'whatsapp' => '-',
            'service_hours' => RtRwSetting::DEFAULT_SERVICE_HOURS,
            'rt_signer_name' => '-',
            'rt_signer_position' => '-',
            'letter_number_format' => RtRwSetting::DEFAULT_LETTER_NUMBER_FORMAT,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Kelurahan -')
            ->assertDontSee('RT -')
            ->assertDontSee('RW -')
            ->assertDontSee('WhatsApp')
            ->assertDontSee('Sekretariat');
    }

    public function test_landing_page_does_not_present_unsaved_default_settings_as_official_contacts(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Kelurahan Sejahtera')
            ->assertDontSee('WhatsApp')
            ->assertDontSee(RtRwSetting::DEFAULT_SERVICE_HOURS)
            ->assertDontSee('Kontak Pengurus');
    }

    public function test_landing_page_hides_zero_requirement_counts(): void
    {
        LetterType::create([
            'name' => 'Surat Tanpa Persyaratan Tambahan',
            'slug' => 'surat-tanpa-persyaratan-tambahan',
            'description' => 'Deskripsi singkat layanan.',
            'required_attachments' => [],
            'additional_fields' => [],
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Surat Tanpa Persyaratan Tambahan')
            ->assertDontSee('0 dokumen')
            ->assertDontSee('0 data tambahan');
    }

    public function test_landing_page_query_count_stays_constant_as_letter_types_increase(): void
    {
        $queryCount = 0;
        $captureQueries = false;
        $queryCounts = [];
        $letterTypeCounts = [0, 1, 9, 15];

        DB::listen(function (QueryExecuted $query) use (&$captureQueries, &$queryCount): void {
            if ($captureQueries) {
                $queryCount++;
            }
        });

        foreach ($letterTypeCounts as $letterTypeCount) {
            while (LetterType::query()->count() < $letterTypeCount) {
                $this->createLetterType((int) LetterType::query()->count() + 1);
            }

            $queryCount = 0;
            $captureQueries = true;
            $this->get(route('home'))->assertOk();
            $captureQueries = false;
            $queryCounts[] = $queryCount;
        }

        $this->assertSame([2, 2, 2, 2], $queryCounts);
    }

    public function test_guest_requesting_the_letter_form_returns_there_after_login(): void
    {
        $user = User::factory()->create();
        $destination = route('warga.letter-requests.create');

        $this->get($destination)
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', $destination);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect($destination);

        $this->get($destination)
            ->assertOk()
            ->assertSee('Ajukan Surat');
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

    private function createLetterType(int $number): LetterType
    {
        return LetterType::create([
            'name' => 'Surat Contoh '.$number,
            'slug' => 'surat-contoh-'.$number,
            'description' => 'Deskripsi contoh.',
            'required_attachments' => [],
            'additional_fields' => [],
        ]);
    }
}

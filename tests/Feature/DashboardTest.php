<?php

namespace Tests\Feature;

use App\Enums\LetterRequestStatus;
use App\Models\LetterType;
use App\Models\RtRwSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_warga_without_requests_sees_onboarding_instead_of_zero_stats(): void
    {
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
        ]);

        $response = $this->actingAs($warga)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Lengkapi profil')
            ->assertSee('Menunggu verifikasi')
            ->assertSee('Ajukan surat')
            ->assertDontSee('Total Pengajuan');

        $this->assertSame(1, substr_count($response->getContent(), 'Ajukan Surat Baru'));
    }

    public function test_warga_with_incomplete_profile_cannot_access_letter_submission(): void
    {
        $warga = User::factory()->incompleteProfile()->create([
            'role' => User::ROLE_WARGA,
        ]);

        $this->actingAs($warga)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Lengkapi profil agar dapat mengajukan surat.')
            ->assertSee('aria-disabled="true"', false)
            ->assertDontSee(route('warga.letter-requests.create'), false);
    }

    public function test_warga_with_requests_sees_status_statistics(): void
    {
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
        ]);
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
        $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus administrasi domisili.',
        ]);

        $this->actingAs($warga)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Total Pengajuan')
            ->assertDontSee('Lengkapi profil')
            ->assertDontSee('Menunggu verifikasi');
    }

    public function test_admin_dashboard_uses_user_name_and_links_to_management_pages(): void
    {
        $admin = $this->createAdmin('Admin Utama');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Selamat Datang, Admin Utama!')
            ->assertDontSee('Pengurus RT')
            ->assertSee('Perlu ditinjau')
            ->assertSee('Menunggu perbaikan warga')
            ->assertSee(route('admin.warga.index'), false)
            ->assertSee(route('admin.letter-types.index'), false)
            ->assertSee('Belum ada jenis surat, warga belum bisa mengajukan')
            ->assertSee(route('admin.letter-types.create'), false);
    }

    public function test_admin_dashboard_lists_oldest_requests_needing_action(): void
    {
        $admin = $this->createAdmin();
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
        $oldestWarga = User::factory()->create(['name' => 'Warga Paling Lama']);
        $oldestRequest = $oldestWarga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Pengajuan lama.',
        ]);
        $oldestRequest->forceFill([
            'status' => LetterRequestStatus::Diajukan,
            'created_at' => now()->subDays(3),
        ])->saveQuietly();

        $recentWarga = User::factory()->create(['name' => 'Warga Terbaru']);
        $recentRequest = $recentWarga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Pengajuan baru.',
        ]);
        $recentRequest->forceFill([
            'status' => LetterRequestStatus::SedangDitinjau,
            'created_at' => now()->subDay(),
        ])->saveQuietly();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Perlu Tindakan')
            ->assertSee('Menunggu lebih dari 2 hari')
            ->assertSee(route('admin.letter-requests.index', ['action' => 'needs_action']), false)
            ->assertSeeInOrder([
                'Warga Paling Lama',
                'Warga Terbaru',
            ]);
    }

    private function createAdmin(?string $name = null): User
    {
        RtRwSetting::query()->firstOrCreate([
            'id' => 1,
        ], [
            'rt_name' => '001',
            'rw_name' => '002',
            'kelurahan' => 'Sejahtera',
            'kecamatan' => 'Makmur',
            'kota' => 'Bandung',
            'provinsi' => 'Jawa Barat',
            'secretariat_address' => 'Jl. Contoh No. 1',
            'postal_code' => '40111',
            'whatsapp' => '628123456789',
            'rt_signer_name' => 'Budi',
            'rt_signer_position' => 'Ketua RT',
            'letter_number_format' => RtRwSetting::DEFAULT_LETTER_NUMBER_FORMAT,
        ]);

        return User::factory()->create([
            'name' => $name ?? 'Pengurus RT',
            'role' => User::ROLE_ADMIN,
        ]);
    }
}

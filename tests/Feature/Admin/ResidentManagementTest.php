<?php

namespace Tests\Feature\Admin;

use App\Enums\UserVerificationStatus;
use App\Models\RtRwSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ResidentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_only_residents_in_the_configured_rt_rw(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->createSettings();

        $ownResident = User::factory()->pendingVerification()->create([
            'name' => 'Warga Sesuai',
            'rt' => '001',
            'rw' => '002',
        ]);
        $otherResident = User::factory()->pendingVerification()->create([
            'name' => 'Warga Lain',
            'rt' => '003',
            'rw' => '002',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.warga.index'))
            ->assertOk()
            ->assertSee($ownResident->name)
            ->assertDontSee($otherResident->name);
    }

    public function test_admin_can_search_and_filter_residents_by_status(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->createSettings();

        User::factory()->pendingVerification()->create([
            'name' => 'Ayu Lestari',
            'rt' => '001',
            'rw' => '002',
        ]);
        User::factory()->create([
            'name' => 'Ayu Terverifikasi',
            'rt' => '001',
            'rw' => '002',
            'verification_status' => UserVerificationStatus::Terverifikasi,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.warga.index', [
                'search' => 'Ayu',
                'status' => UserVerificationStatus::MenungguVerifikasi->value,
            ]))
            ->assertOk()
            ->assertSee('Ayu Lestari')
            ->assertDontSee('Ayu Terverifikasi');
    }

    public function test_admin_can_search_by_nik_and_sees_only_a_masked_nik_in_the_list(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->createSettings();

        $resident = User::factory()->pendingVerification()->create([
            'name' => 'Warga Pencarian NIK',
            'nik' => '3201010101010001',
            'rt' => '001',
            'rw' => '002',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.warga.index', ['search' => $resident->nik]))
            ->assertOk()
            ->assertSee('Warga Pencarian NIK')
            ->assertSee('3201********0001')
            ->assertDontSee('>'.$resident->nik.'<', false);
    }

    public function test_admin_cannot_open_resident_from_another_rt_rw(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->createSettings();
        $resident = User::factory()->pendingVerification()->create([
            'rt' => '003',
            'rw' => '002',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.warga.show', $resident))
            ->assertForbidden();
    }

    public function test_admin_can_verify_pending_resident(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->createSettings();
        $resident = User::factory()->pendingVerification()->create([
            'rt' => '001',
            'rw' => '002',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.warga.verify', $resident))
            ->assertRedirect(route('admin.warga.show', $resident))
            ->assertSessionHas('success');

        $resident->refresh();

        $this->assertSame(UserVerificationStatus::Terverifikasi, $resident->verification_status);
        $this->assertSame($admin->id, $resident->verified_by_id);
        $this->assertNotNull($resident->verification_reviewed_at);
        $this->assertDatabaseHas('staff_audits', [
            'actor_id' => $admin->id,
            'target_user_id' => $resident->id,
            'action' => 'verify_resident',
        ]);
    }

    public function test_admin_can_reject_or_request_correction_with_reason(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->createSettings();
        $rejectedResident = User::factory()->pendingVerification()->create([
            'rt' => '001',
            'rw' => '002',
        ]);
        $correctionResident = User::factory()->pendingVerification()->create([
            'rt' => '001',
            'rw' => '002',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.warga.reject', $rejectedResident), [
                'reason' => 'Foto KTP tidak terbaca dengan jelas.',
            ])
            ->assertRedirect(route('admin.warga.show', $rejectedResident));

        $this->actingAs($admin)
            ->patch(route('admin.warga.request-correction', $correctionResident), [
                'reason' => 'Alamat belum mencantumkan nomor rumah.',
            ])
            ->assertRedirect(route('admin.warga.show', $correctionResident));

        $this->assertSame(
            UserVerificationStatus::Ditolak,
            $rejectedResident->refresh()->verification_status,
        );
        $this->assertSame(
            'Foto KTP tidak terbaca dengan jelas.',
            $rejectedResident->verification_rejected_reason,
        );
        $this->assertSame(
            UserVerificationStatus::BelumLengkap,
            $correctionResident->refresh()->verification_status,
        );
        $this->assertSame(
            'Alamat belum mencantumkan nomor rumah.',
            $correctionResident->verification_rejected_reason,
        );
    }

    public function test_private_ktp_is_available_only_through_a_signed_url(): void
    {
        Storage::fake('s3');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->createSettings();
        $resident = User::factory()->pendingVerification()->create([
            'rt' => '001',
            'rw' => '002',
            'ktp_path' => 'resident-ktp/test.jpg',
        ]);
        Storage::disk('s3')->put($resident->ktp_path, 'ktp');

        $signedUrl = URL::temporarySignedRoute(
            'admin.warga.ktp',
            now()->addMinutes(10),
            ['user' => $resident],
        );

        $this->actingAs($admin)
            ->get($signedUrl)
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private');

        $this->actingAs($admin)
            ->get(route('admin.warga.ktp', $resident))
            ->assertForbidden();
    }

    private function createSettings(): RtRwSetting
    {
        return RtRwSetting::create([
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
    }
}

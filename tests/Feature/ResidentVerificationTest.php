<?php

namespace Tests\Feature;

use App\Enums\UserVerificationStatus;
use App\Models\RtRwSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResidentVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_requires_complete_indonesian_fields(): void
    {
        $user = User::factory()->incompleteProfile()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'name' => 'Warga Baru',
                'email' => $user->email,
                'nik' => '320101320101000',
                'no_hp' => '123',
                'alamat' => '',
                'rt' => 'abc',
                'rw' => '',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors([
                'nik',
                'no_hp',
                'alamat',
                'rt',
                'rw',
            ]);
    }

    public function test_profile_accepts_a_16_digit_nik_without_internal_date_validation(): void
    {
        $user = User::factory()->incompleteProfile()->create();

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => 'Warga Baru',
                'email' => $user->email,
                'nik' => '2222222222222222',
                'no_hp' => '081234567890',
                'alamat' => 'Jl. Merdeka No. 10',
                'rt' => '5',
                'rw' => '4',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('2222222222222222', $user->nik);
        $this->assertSame(UserVerificationStatus::MenungguVerifikasi, $user->verification_status);
    }

    public function test_profile_normalizes_phone_rt_and_rw_and_moves_to_pending_verification(): void
    {
        $user = User::factory()->incompleteProfile()->create();

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => 'Warga Baru',
                'email' => $user->email,
                'nik' => '3201010101010001',
                'no_hp' => '0812-3456-7890',
                'alamat' => 'Jl. Merdeka No. 10',
                'rt' => '1',
                'rw' => '2',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('6281234567890', $user->no_hp);
        $this->assertSame('001', $user->rt);
        $this->assertSame('002', $user->rw);
        $this->assertSame(UserVerificationStatus::MenungguVerifikasi, $user->verification_status);
    }

    public function test_profile_rejects_residents_outside_the_configured_rt_rw(): void
    {
        $user = User::factory()->incompleteProfile()->create();
        RtRwSetting::create([
            'rt_name' => '005',
            'rw_name' => '004',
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

        $this->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'name' => 'Warga Baru',
                'email' => $user->email,
                'nik' => '2222222222222222',
                'no_hp' => '081234567890',
                'alamat' => 'Jl. Merdeka No. 10',
                'rt' => '1',
                'rw' => '2',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors(['rt', 'rw']);

        $this->assertSame(
            UserVerificationStatus::BelumLengkap,
            $user->refresh()->verification_status,
        );
    }

    public function test_nik_must_be_unique(): void
    {
        User::factory()->create(['nik' => '3201010101010001']);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'nik' => '3201010101010001',
                'no_hp' => $user->no_hp,
                'alamat' => $user->alamat,
                'rt' => $user->rt,
                'rw' => $user->rw,
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors('nik');
    }

    public function test_changing_nik_or_rt_rw_resets_verified_account_to_pending(): void
    {
        $user = User::factory()->create([
            'nik' => '3201010101010001',
            'rt' => '001',
            'rw' => '002',
            'verification_status' => UserVerificationStatus::Terverifikasi,
        ]);

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'nik' => '3201010101010002',
                'no_hp' => $user->no_hp,
                'alamat' => $user->alamat,
                'rt' => '2',
                'rw' => '002',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            UserVerificationStatus::MenungguVerifikasi,
            $user->refresh()->verification_status,
        );
    }

    public function test_rejected_resident_moves_back_to_pending_after_completing_profile(): void
    {
        $user = User::factory()->create([
            'verification_status' => UserVerificationStatus::Ditolak,
            'verification_rejected_reason' => 'Alamat belum lengkap.',
        ]);

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'nik' => $user->nik,
                'no_hp' => $user->no_hp,
                'alamat' => 'Jl. Merdeka No. 10',
                'rt' => $user->rt,
                'rw' => $user->rw,
            ])
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertSame(UserVerificationStatus::MenungguVerifikasi, $user->verification_status);
        $this->assertNull($user->verification_rejected_reason);
    }

    public function test_changing_email_does_not_change_manual_profile_verification_status(): void
    {
        $user = User::factory()->create([
            'verification_status' => UserVerificationStatus::Terverifikasi,
        ]);

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => 'email-baru@example.test',
                'nik' => $user->nik,
                'no_hp' => $user->no_hp,
                'alamat' => $user->alamat,
                'rt' => $user->rt,
                'rw' => $user->rw,
            ])
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(UserVerificationStatus::Terverifikasi, $user->verification_status);
    }

    public function test_ktp_upload_is_stored_on_the_private_disk(): void
    {
        Storage::fake('s3');
        $user = User::factory()->incompleteProfile()->create();

        $this->actingAs($user)
            ->call('PATCH', '/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'nik' => '3201010101010001',
                'no_hp' => '081234567890',
                'alamat' => 'Jl. Merdeka No. 10',
                'rt' => '1',
                'rw' => '2',
            ], [], [
                'ktp' => UploadedFile::fake()->image('ktp.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $path = $user->refresh()->ktp_path;

        $this->assertNotNull($path);
        Storage::disk('s3')->assertExists($path);
    }

    public function test_profile_verification_is_the_only_manual_guard_for_opening_submission_form(): void
    {
        $verifiedResident = User::factory()->create();

        $this->actingAs($verifiedResident)
            ->get(route('warga.letter-requests.create'))
            ->assertOk();

        $pendingResident = User::factory()->pendingVerification()->create();

        $this->actingAs($pendingResident)
            ->get(route('warga.letter-requests.create'))
            ->assertRedirect('/profile')
            ->assertSessionHas(
                'error',
                'Profil Anda belum terverifikasi. Lengkapi data profil agar dapat mengajukan surat.',
            );

    }
}

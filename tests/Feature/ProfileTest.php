<?php

namespace Tests\Feature;

use App\Enums\LetterRequestStatus;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response
            ->assertOk()
            ->assertSee('<title>Profil Saya | Surat RT/RW</title>', false)
            ->assertSee('Perbarui Kata Sandi')
            ->assertSee('Anonimkan Akun');
    }

    public function test_incomplete_profile_uses_a_warning_alert(): void
    {
        $user = User::factory()->incompleteProfile()->create();

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Profil belum terverifikasi. Lengkapi data profil agar dapat mengajukan surat.')
            ->assertSee('role="alert"', false)
            ->assertSee('text-red-800', false);
    }

    public function test_unverified_email_redirects_profile_access_to_verification_notice(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get('/profile')
            ->assertRedirect(route('verification.notice'));
    }

    public function test_profile_information_can_be_updated(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'nik' => $user->nik,
                'no_hp' => $user->no_hp,
                'alamat' => $user->alamat,
                'rt' => $user->rt,
                'rw' => $user->rw,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('verification.notice'));

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_email_verified_at_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
                'nik' => $user->nik,
                'no_hp' => $user->no_hp,
                'alamat' => $user->alamat,
                'rt' => $user->rt,
                'rw' => $user->rw,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_profile_rejects_a_phone_number_used_by_another_user(): void
    {
        $existing = User::factory()->create(['no_hp' => '6281234567890']);
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'nik' => $user->nik,
                'no_hp' => '081234567890',
                'alamat' => $user->alamat,
                'rt' => $user->rt,
                'rw' => $user->rw,
            ]);

        $response
            ->assertSessionHasErrors('no_hp')
            ->assertSessionHasErrors([
                'no_hp' => 'Nomor HP ini sudah terdaftar pada akun lain.',
            ]);
        $this->assertSame($existing->no_hp, $existing->fresh()->no_hp);
    }

    public function test_user_can_anonymize_their_account_and_keep_letter_requests(): void
    {
        Storage::fake('s3');
        $user = User::factory()->create([
            'ktp_path' => 'resident-ktp/user.jpg',
        ]);
        Storage::disk('s3')->put($user->ktp_path, 'ktp');
        $letterRequest = $user->letterRequests()->create([
            'letter_type_id' => LetterType::create([
                'name' => 'Surat Keterangan Domisili',
            ])->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = LetterRequestStatus::Disetujui;
        $letterRequest->letter_number = '001/RT.01/RW.02/XII/2026';
        $letterRequest->verification_token = '550e8400-e29b-41d4-a716-446655440010';
        $letterRequest->save();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $anonymizedUser = $user->fresh();

        $this->assertModelExists($anonymizedUser);
        $this->assertSame('Warga Anonim', $anonymizedUser->name);
        $this->assertSame('anonymized-'.$user->id.'@invalid.example', $anonymizedUser->email);
        $this->assertNull($anonymizedUser->nik);
        $this->assertNull($anonymizedUser->nik_hash);
        $this->assertNull($anonymizedUser->no_hp);
        $this->assertNull($anonymizedUser->alamat);
        $this->assertNotNull($anonymizedUser->anonymized_at);
        $this->assertModelExists($letterRequest->fresh());
        Storage::disk('s3')->assertMissing('resident-ktp/user.jpg');
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_admin_account_cannot_be_permanently_deleted(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_super_admin' => true,
        ]);

        $this->actingAs($admin)
            ->delete('/profile', ['password' => 'password'])
            ->assertForbidden()
            ->assertSee('Akun pengurus tidak dapat dihapus permanen');

        $this->assertModelExists($admin->fresh());
    }
}

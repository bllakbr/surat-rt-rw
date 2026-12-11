<?php

namespace Tests\Feature;

use App\Enums\LetterRequestStatus;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\RtRwSetting;
use App\Models\User;
use App\Services\LetterVerificationQr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class VerificationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_page_shows_valid_letter_without_private_identity_data(): void
    {
        $letterRequest = $this->createApprovedLetter();

        $this->get(route('verification.show', [
            'verificationToken' => $letterRequest->verification_token,
        ]))
            ->assertOk()
            ->assertSee('VALID')
            ->assertSee($letterRequest->letter_number)
            ->assertSee('Surat Keterangan Domisili')
            ->assertSee('11 Desember 2026')
            ->assertSee('B*** S******')
            ->assertSee('RT 001 / RW 002')
            ->assertSee('Ketua RT')
            ->assertDontSee($letterRequest->user->nik)
            ->assertDontSee($letterRequest->user->alamat);
    }

    public function test_unknown_token_returns_neutral_message(): void
    {
        $this->get(route('verification.show', [
            'verificationToken' => (string) Str::uuid(),
        ]))
            ->assertOk()
            ->assertSee('Surat tidak ditemukan')
            ->assertSee('Token verifikasi tidak dikenal atau surat tidak tersedia.')
            ->assertDontSee('VALID')
            ->assertDontSee('TIDAK BERLAKU');
    }

    public function test_revoked_letter_is_not_valid(): void
    {
        $letterRequest = $this->createApprovedLetter();
        $letterRequest->revoked_at = now();
        $letterRequest->revocation_reason = 'Data penerima surat diperbaiki.';
        $letterRequest->save();

        $this->get(route('verification.show', [
            'verificationToken' => $letterRequest->verification_token,
        ]))
            ->assertOk()
            ->assertSee('TIDAK BERLAKU')
            ->assertDontSee('VALID');
    }

    public function test_expired_letter_is_not_valid(): void
    {
        $letterRequest = $this->createApprovedLetter();
        $letterRequest->expires_at = now()->subDay();
        $letterRequest->save();

        $this->get(route('verification.show', [
            'verificationToken' => $letterRequest->verification_token,
        ]))
            ->assertOk()
            ->assertSee('TIDAK BERLAKU')
            ->assertDontSee('VALID');
    }

    public function test_landing_page_check_form_redirects_to_public_verification(): void
    {
        $letterRequest = $this->createApprovedLetter();

        $this->post(route('verification.check'), [
            'token' => $letterRequest->verification_token,
        ])
            ->assertRedirect(route('verification.show', [
                'verificationToken' => $letterRequest->verification_token,
            ]));
    }

    public function test_qr_is_generated_locally_as_a_png_data_uri(): void
    {
        $letterRequest = $this->createApprovedLetter();

        $dataUri = app(LetterVerificationQr::class)->dataUri($letterRequest);

        $this->assertStringStartsWith('data:image/png;base64,', $dataUri);
        $this->assertStringStartsWith(
            "\x89PNG\r\n\x1a\n",
            base64_decode(substr($dataUri, strlen('data:image/png;base64,')), true),
        );
    }

    public function test_verification_endpoint_is_rate_limited(): void
    {
        RateLimiter::clear('|127.0.0.1');

        for ($attempt = 0; $attempt < 30; $attempt++) {
            $this->get(route('verification.show', [
                'verificationToken' => (string) Str::uuid(),
            ]))->assertOk();
        }

        $this->get(route('verification.show', [
            'verificationToken' => (string) Str::uuid(),
        ]))->assertTooManyRequests();
    }

    public function test_admin_can_revoke_an_approved_letter_with_a_reason(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $letterRequest = $this->createApprovedLetter();

        $this->actingAs($admin)
            ->patch(route('admin.letter-requests.revoke', $letterRequest), [
                'reason' => 'Surat diterbitkan berdasarkan data yang salah.',
            ])
            ->assertRedirect(route('admin.letter-requests.show', $letterRequest));

        $letterRequest->refresh();
        $this->assertNotNull($letterRequest->revoked_at);
        $this->assertSame('Surat diterbitkan berdasarkan data yang salah.', $letterRequest->revocation_reason);
        $this->assertSame($admin->id, $letterRequest->revoked_by_id);
    }

    public function test_admin_must_provide_a_revocation_reason(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $letterRequest = $this->createApprovedLetter();

        $this->actingAs($admin)
            ->from(route('admin.letter-requests.show', $letterRequest))
            ->patch(route('admin.letter-requests.revoke', $letterRequest), [])
            ->assertRedirect(route('admin.letter-requests.show', $letterRequest))
            ->assertSessionHasErrors('reason');

        $this->assertNull($letterRequest->fresh()->revoked_at);
    }

    public function test_warga_cannot_revoke_a_letter(): void
    {
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
        ]);
        $letterRequest = $this->createApprovedLetter();

        $this->actingAs($warga)
            ->patch(route('admin.letter-requests.revoke', $letterRequest), [
                'reason' => 'Tidak sah.',
            ])
            ->assertForbidden();
    }

    private function createApprovedLetter(): LetterRequest
    {
        RtRwSetting::create([
            'id' => 1,
            'rt_name' => '001',
            'rw_name' => '002',
            'kelurahan' => 'Contoh',
            'kecamatan' => 'Contoh',
            'kota' => 'Contoh',
            'provinsi' => 'Contoh',
            'secretariat_address' => 'Jl. Contoh',
            'postal_code' => '12345',
            'whatsapp' => '628123456789',
            'rt_signer_name' => 'Ketua RT',
            'rt_signer_position' => 'Ketua RT',
            'letter_number_format' => RtRwSetting::DEFAULT_LETTER_NUMBER_FORMAT,
        ]);

        $warga = User::factory()->create([
            'name' => 'Budi Santoso',
            'nik' => '3201010101010001',
            'alamat' => 'Jl. Rahasia No. 10',
        ]);
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
            'slug' => 'surat-keterangan-domisili',
            'validity_days' => 30,
        ]);

        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Administrasi domisili.',
        ]);
        $letterRequest->status = LetterRequestStatus::Disetujui;
        $letterRequest->letter_number = '001/RT.001/RW.002/XII/2026';
        $letterRequest->approved_at = '2026-12-11 10:00:00';
        $letterRequest->verification_token = (string) Str::uuid();
        $letterRequest->expires_at = '2027-01-10 10:00:00';
        $letterRequest->save();

        return $letterRequest;
    }
}

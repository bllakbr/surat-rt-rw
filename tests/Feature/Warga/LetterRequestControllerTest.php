<?php

namespace Tests\Feature\Warga;

use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class LetterRequestControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_for_letter_requests(): void
    {
        $this->get(route('warga.letter-requests.index'))
            ->assertRedirect(route('login'));
    }

    public function test_warga_letter_request_list_ignores_corrupted_cached_type_options(): void
    {
        $warga = $this->createWarga();
        $this->createLetterType();
        Cache::put('letter-types.options.v2', ['legacy string value'], 3600);

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.index'))
            ->assertOk()
            ->assertSee('Surat Keterangan Domisili');
    }

    public function test_warga_submission_stores_attachment_and_initial_status_log(): void
    {
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();
        $disk = config('filesystems.default');
        Storage::fake($disk);

        $this->actingAs($warga)
            ->post(route('warga.letter-requests.store'), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengurus surat keterangan domisili.',
                'attachment' => UploadedFile::fake()->createWithContent(
                    'lampiran.pdf',
                    '%PDF-1.4 sample attachment',
                ),
            ])
            ->assertRedirect(route('warga.letter-requests.index'));

        $letterRequest = LetterRequest::query()
            ->where('user_id', $warga->id)
            ->sole();

        $this->assertSame(LetterRequest::STATUS_DIAJUKAN, $letterRequest->status);
        $this->assertDatabaseHas('request_logs', [
            'letter_request_id' => $letterRequest->id,
            'user_id' => $warga->id,
            'status' => LetterRequest::STATUS_DIAJUKAN,
        ]);
        Storage::disk($disk)->assertExists($letterRequest->attachment);
    }

    public function test_warga_submission_continues_when_attachment_storage_fails(): void
    {
        $warga = $this->createWarga();
        $letterType = $this->createLetterType();

        Storage::shouldReceive('disk')
            ->once()
            ->andThrow(new RuntimeException('Storage unavailable'));

        $this->actingAs($warga)
            ->post(route('warga.letter-requests.store'), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengurus surat keterangan domisili.',
                'attachment' => UploadedFile::fake()->createWithContent(
                    'lampiran.pdf',
                    '%PDF-1.4 sample attachment',
                ),
            ])
            ->assertRedirect(route('warga.letter-requests.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('letter_requests', [
            'user_id' => $warga->id,
            'letter_type_id' => $letterType->id,
            'status' => LetterRequest::STATUS_DIAJUKAN,
        ]);
    }

    public function test_warga_can_download_their_own_attachment(): void
    {
        $warga = $this->createWarga();
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $this->createLetterType()->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
            'attachment' => 'attachments/milik-sendiri.pdf',
        ]);
        $disk = config('filesystems.default');
        Storage::fake($disk);
        Storage::disk($disk)->put($letterRequest->attachment, '%PDF-1.4 sample attachment');

        $this->actingAs($warga)
            ->get(route('warga.letter-requests.attachment', $letterRequest))
            ->assertOk();
    }

    public function test_warga_cannot_download_another_wargas_attachment(): void
    {
        $owner = $this->createWarga();
        $otherWarga = $this->createWarga();
        $letterRequest = $owner->letterRequests()->create([
            'letter_type_id' => $this->createLetterType()->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
            'attachment' => 'attachments/milik-warga-lain.pdf',
        ]);
        $disk = config('filesystems.default');
        Storage::fake($disk);
        Storage::disk($disk)->put($letterRequest->attachment, '%PDF-1.4 sample attachment');

        $this->actingAs($otherWarga)
            ->get(route('warga.letter-requests.attachment', $letterRequest))
            ->assertForbidden();
    }

    private function createWarga(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_WARGA,
            'nik' => fake()->unique()->numerify('################'),
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Contoh No. 1',
            'rt' => '01',
            'rw' => '02',
        ]);
    }

    private function createLetterType(): LetterType
    {
        return LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
    }
}

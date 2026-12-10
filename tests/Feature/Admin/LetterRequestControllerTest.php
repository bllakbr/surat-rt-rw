<?php

namespace Tests\Feature\Admin;

use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class LetterRequestControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_warga_is_forbidden_from_admin_letter_requests(): void
    {
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
        ]);

        $this->actingAs($warga)
            ->get(route('admin.letter-requests.index'))
            ->assertForbidden();
    }

    public function test_admin_letter_request_list_ignores_corrupted_cached_type_options(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
        Cache::put('letter-types.options.v2', ['legacy string value'], 3600);

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.index'))
            ->assertOk()
            ->assertSee('Surat Keterangan Domisili');
    }

    public function test_admin_can_download_another_wargas_approved_letter_pdf(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
        ]);
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = LetterRequest::STATUS_DISETUJUI;
        $letterRequest->letter_number = '001/RT.01/RW.02/XII/2026';
        $letterRequest->save();

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.pdf', $letterRequest))
            ->assertDownload('surat-surat-keterangan-domisili-001-rt-01-rw-02-xii-2026.pdf')
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeaderContains('Content-Disposition', 'attachment');
    }

    public function test_admin_can_preview_another_wargas_approved_letter_pdf_inline(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
        ]);
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = LetterRequest::STATUS_DISETUJUI;
        $letterRequest->letter_number = '001/RT.01/RW.02/XII/2026';
        $letterRequest->save();

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.pdf.preview', $letterRequest))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeaderContains('Content-Disposition', 'inline');
    }

    public function test_admin_cannot_download_letter_pdf_before_approval(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
        ]);
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.pdf', $letterRequest))
            ->assertForbidden();
    }

    public function test_admin_letter_details_show_separate_preview_and_download_links(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
        ]);
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = LetterRequest::STATUS_DISETUJUI;
        $letterRequest->save();

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.show', $letterRequest))
            ->assertOk()
            ->assertSee(route('admin.letter-requests.pdf.preview', $letterRequest), false)
            ->assertSee(route('admin.letter-requests.pdf', $letterRequest), false)
            ->assertSee('download', false)
            ->assertSee('Pratinjau PDF')
            ->assertSee('Unduh PDF');
    }

    public function test_warga_cannot_use_the_admin_letter_pdf_endpoint(): void
    {
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
        ]);
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = LetterRequest::STATUS_DISETUJUI;
        $letterRequest->save();

        $this->actingAs($warga)
            ->get(route('admin.letter-requests.pdf', $letterRequest))
            ->assertForbidden();
    }

    public function test_admin_request_pages_report_server_timing_and_log_the_route_duration(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        Log::spy();

        $response = $this->actingAs($admin)
            ->get(route('admin.letter-requests.index'))
            ->assertOk();

        $this->assertTrue(
            str_starts_with((string) $response->headers->get('Server-Timing'), 'app;dur='),
        );
        Log::shouldHaveReceived('info')
            ->with('request.performance', \Mockery::on(
                fn (array $context): bool => $context['route'] === 'admin.letter-requests.index'
                    && $context['duration_ms'] > 0,
            ))
            ->once();
    }

    public function test_admin_approval_updates_request_and_adds_status_log(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $warga = User::factory()->create();
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = LetterRequest::STATUS_DIVERIFIKASI;
        $letterRequest->save();

        $this->actingAs($admin)
            ->patch(route('admin.letter-requests.status', $letterRequest), [
                'status' => LetterRequest::STATUS_DISETUJUI,
            ])
            ->assertRedirect(route('admin.letter-requests.show', $letterRequest));

        $approvedRequest = $letterRequest->fresh();

        $this->assertSame(LetterRequest::STATUS_DISETUJUI, $approvedRequest->status);
        $this->assertNotNull($approvedRequest->letter_number);
        $this->assertNotNull($approvedRequest->approved_at);
        $this->assertDatabaseHas('request_logs', [
            'letter_request_id' => $letterRequest->id,
            'user_id' => $admin->id,
            'status' => LetterRequest::STATUS_DISETUJUI,
        ]);
    }
}

<?php

namespace Tests\Feature\Admin;

use App\Enums\LetterRequestStatus;
use App\Models\LetterType;
use App\Models\LetterRequest;
use App\Models\RtRwSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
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
        $admin = $this->createAdmin();
        LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
        Cache::put('letter-types.options.v2', ['legacy string value'], 3600);

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.index'))
            ->assertOk()
            ->assertSee('Surat Keterangan Domisili');
    }

    public function test_admin_letter_request_list_shows_letter_numbers_and_sorts_by_date(): void
    {
        $admin = $this->createAdmin();
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
        $olderWarga = User::factory()->create([
            'name' => 'Warga Lama',
        ]);
        $olderRequest = $olderWarga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Pengajuan lama.',
        ]);
        $olderRequest->forceFill(['created_at' => now()->subDay()])->saveQuietly();

        $newerWarga = User::factory()->create([
            'name' => 'Warga Baru',
        ]);
        $newerRequest = $newerWarga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Pengajuan baru.',
        ]);
        $newerRequest->forceFill([
            'created_at' => now(),
            'letter_number' => '001/RT.01/RW.02/XII/2026',
        ])->saveQuietly();

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.index', [
                'sort' => 'date',
                'direction' => 'asc',
            ]))
            ->assertOk()
            ->assertSee('Nomor Surat')
            ->assertSee('001/RT.01/RW.02/XII/2026')
            ->assertSee('Reset')
            ->assertSeeInOrder([
                'Warga Lama',
                'Warga Baru',
            ]);
    }

    public function test_admin_letter_request_list_filters_requests_needing_action(): void
    {
        $admin = $this->createAdmin();
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
        $submittedWarga = User::factory()->create(['name' => 'Warga Diajukan']);
        $submittedRequest = $submittedWarga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Pengajuan baru.',
        ]);
        $submittedRequest->forceFill([
            'status' => LetterRequestStatus::Diajukan,
        ])->saveQuietly();

        $reviewedWarga = User::factory()->create(['name' => 'Warga Ditinjau']);
        $reviewedRequest = $reviewedWarga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Pengajuan sedang ditinjau.',
        ]);
        $reviewedRequest->forceFill([
            'status' => LetterRequestStatus::SedangDitinjau,
        ])->saveQuietly();

        $correctionWarga = User::factory()->create(['name' => 'Warga Perlu Perbaikan']);
        $correctionRequest = $correctionWarga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Pengajuan perlu diperbaiki.',
        ]);
        $correctionRequest->forceFill([
            'status' => LetterRequestStatus::PerluPerbaikan,
        ])->saveQuietly();

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.index', ['action' => 'needs_action']))
            ->assertOk()
            ->assertSee('Menampilkan pengajuan yang perlu ditindaklanjuti.')
            ->assertSee('Warga Diajukan')
            ->assertSee('Warga Ditinjau')
            ->assertDontSee('Warga Perlu Perbaikan');
    }

    public function test_admin_can_download_another_wargas_approved_letter_pdf(): void
    {
        $admin = $this->createAdmin();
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
        $letterRequest->status = LetterRequestStatus::Disetujui;
        $letterRequest->letter_number = '001/RT.01/RW.02/XII/2026';
        $letterRequest->verification_token = '550e8400-e29b-41d4-a716-446655440001';
        $letterRequest->save();

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.pdf', $letterRequest))
            ->assertDownload('surat-surat-keterangan-domisili-001-rt-01-rw-02-xii-2026.pdf')
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private')
            ->assertHeaderContains('Content-Disposition', 'attachment');
    }

    public function test_admin_can_preview_another_wargas_approved_letter_pdf_inline(): void
    {
        $admin = $this->createAdmin();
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
        $letterRequest->status = LetterRequestStatus::Disetujui;
        $letterRequest->letter_number = '001/RT.01/RW.02/XII/2026';
        $letterRequest->verification_token = '550e8400-e29b-41d4-a716-446655440002';
        $letterRequest->save();

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.pdf.preview', $letterRequest))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private')
            ->assertHeaderContains('Content-Disposition', 'inline');
    }

    public function test_admin_cannot_download_letter_pdf_before_approval(): void
    {
        $admin = $this->createAdmin();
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
        $admin = $this->createAdmin();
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
        $letterRequest->status = LetterRequestStatus::Disetujui;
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
        $letterRequest->status = LetterRequestStatus::Disetujui;
        $letterRequest->save();

        $this->actingAs($warga)
            ->get(route('admin.letter-requests.pdf', $letterRequest))
            ->assertForbidden();
    }

    public function test_admin_request_pages_report_server_timing_and_log_the_route_duration(): void
    {
        $admin = $this->createAdmin();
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
        $admin = $this->createAdmin();
        $warga = User::factory()->create();
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = LetterRequestStatus::SedangDitinjau;
        $letterRequest->save();

        $this->actingAs($admin)
            ->patch(route('admin.letter-requests.status', $letterRequest), [
                'status' => LetterRequestStatus::Disetujui->value,
            ])
            ->assertRedirect(route('admin.letter-requests.show', $letterRequest));

        $approvedRequest = $letterRequest->fresh();

        $this->assertSame(LetterRequestStatus::Disetujui, $approvedRequest->status);
        $this->assertNotNull($approvedRequest->letter_number);
        $this->assertNotNull($approvedRequest->approved_at);
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            $approvedRequest->verification_token,
        );
        $this->assertNotNull($approvedRequest->expires_at);
        $this->assertDatabaseHas('request_logs', [
            'letter_request_id' => $letterRequest->id,
            'user_id' => $admin->id,
            'status' => LetterRequestStatus::Disetujui->value,
        ]);
    }

    public function test_admin_cannot_skip_from_submitted_to_approved(): void
    {
        $admin = $this->createAdmin();
        $warga = User::factory()->create();
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => LetterType::create([
                'name' => 'Surat Keterangan Domisili',
            ])->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.letter-requests.show', $letterRequest))
            ->patch(route('admin.letter-requests.status', $letterRequest), [
                'status' => LetterRequestStatus::Disetujui->value,
            ])
            ->assertRedirect(route('admin.letter-requests.show', $letterRequest))
            ->assertSessionHasErrors('status');

        $this->assertSame(LetterRequestStatus::Diajukan, $letterRequest->fresh()->status);
        $this->assertDatabaseMissing('request_logs', [
            'letter_request_id' => $letterRequest->id,
            'status' => LetterRequestStatus::Disetujui->value,
        ]);
    }

    #[DataProvider('statusesRequiringNotes')]
    public function test_admin_must_provide_note_for_revision_or_rejection(
        LetterRequestStatus $status,
    ): void {
        $admin = $this->createAdmin();
        $warga = User::factory()->create();
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => LetterType::create([
                'name' => 'Surat Keterangan Domisili',
            ])->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = LetterRequestStatus::SedangDitinjau;
        $letterRequest->save();

        $this->actingAs($admin)
            ->from(route('admin.letter-requests.show', $letterRequest))
            ->patch(route('admin.letter-requests.status', $letterRequest), [
                'status' => $status->value,
            ])
            ->assertRedirect(route('admin.letter-requests.show', $letterRequest))
            ->assertSessionHasErrors('admin_note');

        $this->assertSame(LetterRequestStatus::SedangDitinjau, $letterRequest->fresh()->status);
        $this->assertDatabaseMissing('request_logs', [
            'letter_request_id' => $letterRequest->id,
            'status' => $status->value,
        ]);
    }

    public static function statusesRequiringNotes(): array
    {
        return [
            'perlu perbaikan' => [LetterRequestStatus::PerluPerbaikan],
            'ditolak' => [LetterRequestStatus::Ditolak],
        ];
    }

    public function test_admin_cannot_open_letter_request_from_another_rt_rw(): void
    {
        $admin = $this->createAdmin();
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
            'rt' => '003',
            'rw' => '002',
        ]);
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => LetterType::create([
                'name' => 'Surat Keterangan Domisili',
            ])->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.show', $letterRequest))
            ->assertForbidden();
    }

    public function test_admin_can_search_another_wargas_letter_request_by_nik(): void
    {
        $admin = $this->createAdmin();
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
            'nik' => '3201010101010004',
        ]);
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => LetterType::create([
                'name' => 'Surat Keterangan Domisili',
            ])->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.index', ['search' => $warga->nik]))
            ->assertOk()
            ->assertSee($warga->name);
    }

    private function createAdmin(): User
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
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function test_admin_letter_details_show_direct_actions_for_submitted_request(): void
    {
        $admin = $this->createAdmin();
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
        ]);
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => LetterType::create([
                'name' => 'Surat Keterangan Domisili',
            ])->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.show', $letterRequest))
            ->assertOk()
            ->assertSee('data-loading-feedback', false)
            ->assertSee('name="status" value="perlu_perbaikan"', false)
            ->assertSee('name="status" value="disetujui"', false)
            ->assertSee('name="status" value="ditolak"', false)
            ->assertDontSee('name="status" value="sedang_ditinjau"', false)
            ->assertSee('Minta Perbaikan')
            ->assertSee('Setujui')
            ->assertSee('Tolak');
    }


    public function test_admin_status_update_without_status_returns_required_validation_error(): void
    {
        $admin = $this->createAdmin();
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
        ]);
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => LetterType::create([
                'name' => 'Surat Keterangan Domisili',
            ])->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.letter-requests.show', $letterRequest))
            ->patch(route('admin.letter-requests.status', $letterRequest), [
                'admin_note' => '',
            ])
            ->assertRedirect(route('admin.letter-requests.show', $letterRequest))
            ->assertSessionHasErrors([
                'status' => 'Status pengajuan wajib dipilih.',
            ]);

        $this->assertSame(LetterRequestStatus::Diajukan, $letterRequest->fresh()->status);
        $this->assertDatabaseMissing('request_logs', [
            'letter_request_id' => $letterRequest->id,
            'status' => LetterRequestStatus::SedangDitinjau->value,
        ]);
    }


    public function test_admin_can_preview_a_completed_letter_without_a_verification_token(): void
    {
        $admin = $this->createAdmin();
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
        $letterRequest->forceFill([
            'status' => LetterRequestStatus::Selesai,
            'letter_number' => '001/RT.01/RW.02/XII/2026',
            'approved_at' => now(),
            'verification_token' => null,
        ])->saveQuietly();

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.pdf.preview', $letterRequest))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private')
            ->assertHeaderContains('Content-Disposition', 'inline');

        $this->assertNotNull($letterRequest->fresh()->verification_token);
    }

}

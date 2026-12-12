<?php

namespace Tests\Feature\Admin;

use App\Enums\LetterRequestStatus;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\RtRwSetting;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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
            ->assertSee('Perlu diproses (2)')
            ->assertSee('Warga Diajukan')
            ->assertSee('Warga Ditinjau')
            ->assertDontSee('Warga Perlu Perbaikan');
    }

    public function test_admin_letter_request_index_renders_a_badge_for_every_status(): void
    {
        $admin = $this->createAdmin();
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
        $createdAt = now()->startOfSecond();

        foreach (LetterRequestStatus::cases() as $index => $status) {
            $letterRequest = $this->createIndexRequest(
                $letterType,
                'Pemohon Status '.$index,
                $status,
            );
            $letterRequest->forceFill(['created_at' => $createdAt])->saveQuietly();
        }

        $response = $this->actingAs($admin)
            ->get(route('admin.letter-requests.index'))
            ->assertOk();

        foreach (LetterRequestStatus::cases() as $status) {
            $badgePattern = sprintf(
                '/<span class="%s">\s*%s\s*<\/span>/',
                preg_quote(
                    'inline-flex whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold tracking-normal '.$status->badgeClasses(),
                    '/',
                ),
                preg_quote($status->label(), '/'),
            );

            $this->assertMatchesRegularExpression($badgePattern, $response->getContent());
        }
    }

    #[DataProvider('statusesWithIndexActions')]
    public function test_admin_letter_request_index_shows_safe_actions_and_policy_gated_pdf_links(
        LetterRequestStatus $status,
        string $expectedAction,
        bool $canPrint,
    ): void {
        $admin = $this->createAdmin();
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
        $letterRequest = $this->createIndexRequest($letterType, 'Pemohon Aksi', $status);

        $response = $this->actingAs($admin)
            ->get(route('admin.letter-requests.index'))
            ->assertOk()
            ->assertSee($expectedAction);

        $response->assertSee(route('admin.letter-requests.show', $letterRequest));
        $response->assertDontSee('Setujui');
        $response->assertDontSee('Tolak');

        if ($canPrint) {
            $response
                ->assertSee(route('admin.letter-requests.pdf.preview', $letterRequest))
                ->assertSee(route('admin.letter-requests.pdf', $letterRequest))
                ->assertSee('aria-label="Pratinjau PDF"', false)
                ->assertSee('aria-label="Unduh PDF"', false)
                ->assertSee('min-h-11 min-w-11', false);
        } else {
            $response
                ->assertDontSee(route('admin.letter-requests.pdf.preview', $letterRequest))
                ->assertDontSee(route('admin.letter-requests.pdf', $letterRequest));
        }
    }

    public static function statusesWithIndexActions(): array
    {
        return collect(LetterRequestStatus::cases())
            ->mapWithKeys(function (LetterRequestStatus $status): array {
                $isAwaitingAdminDecision = in_array($status, [
                    LetterRequestStatus::Diajukan,
                    LetterRequestStatus::SedangDitinjau,
                ], true);
                $canPrint = in_array($status, [
                    LetterRequestStatus::Disetujui,
                    LetterRequestStatus::Selesai,
                ], true);

                return [
                    $status->value => [
                        $status,
                        $isAwaitingAdminDecision ? 'Proses' : 'Detail',
                        $canPrint,
                    ],
                ];
            })
            ->all();
    }

    public function test_admin_letter_request_index_filters_need_action_chip_with_search_and_type(): void
    {
        $admin = $this->createAdmin();
        $matchingType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
        $otherType = LetterType::create([
            'name' => 'Surat Keterangan Usaha',
        ]);

        $submittedRequest = $this->createIndexRequest(
            $matchingType,
            'Pemohon Filter RT',
            LetterRequestStatus::Diajukan,
            ['purpose' => 'Permohonan sesuai pencarian.'],
        );
        $reviewedRequest = $this->createIndexRequest(
            $matchingType,
            'Pemohon Filter RW',
            LetterRequestStatus::SedangDitinjau,
            ['purpose' => 'Masih menunggu pemeriksaan.'],
        );
        $this->createIndexRequest(
            $otherType,
            'Pemohon Filter Jenis Lain',
            LetterRequestStatus::Diajukan,
        );
        $this->createIndexRequest(
            $matchingType,
            'Pemohon Filter Tidak Aktif',
            LetterRequestStatus::PerluPerbaikan,
        );
        $this->createIndexRequest(
            $matchingType,
            'Pemohon Filter RT Lain',
            LetterRequestStatus::Diajukan,
            [],
            ['rt' => '003'],
        );
        $filters = [
            'search' => 'Pemohon Filter',
            'letter_type_id' => $matchingType->id,
        ];

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.index', $filters))
            ->assertOk()
            ->assertSee('Perlu diproses (2)')
            ->assertSee(route('admin.letter-requests.index', $filters + ['action' => 'needs_action']))
            ->assertSee(route('admin.letter-requests.index', $filters));

        $actionFilters = $filters + ['action' => 'needs_action'];

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.index', $actionFilters))
            ->assertOk()
            ->assertSee('Pemohon Filter RT')
            ->assertSee('Pemohon Filter RW')
            ->assertDontSee('Pemohon Filter Jenis Lain')
            ->assertDontSee('Pemohon Filter Tidak Aktif')
            ->assertDontSee('Pemohon Filter RT Lain');

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.index', $actionFilters + [
                'status' => LetterRequestStatus::Diajukan->value,
            ]))
            ->assertOk()
            ->assertSee($submittedRequest->user->name)
            ->assertDontSee($reviewedRequest->user->name);
    }

    public function test_admin_letter_request_index_empty_state_and_pagination_preserve_filters(): void
    {
        $admin = $this->createAdmin();
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
        $filters = [
            'search' => 'Tidak Ada Pemohon',
            'letter_type_id' => $letterType->id,
        ];

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.index', $filters))
            ->assertOk()
            ->assertSee('Tidak ada pengajuan yang sesuai dengan kriteria pencarian.')
            ->assertSee('Perlu diproses (0)')
            ->assertSee('Bersihkan');

        $matchingFilters = [
            'search' => 'Pemohon Halaman',
            'letter_type_id' => $letterType->id,
        ];

        for ($index = 1; $index <= 12; $index++) {
            $this->createIndexRequest(
                $letterType,
                sprintf('Pemohon Halaman %02d', $index),
                LetterRequestStatus::Diajukan,
                ['created_at' => now()->startOfSecond()],
            );
        }

        $firstPage = $this->actingAs($admin)
            ->get(route('admin.letter-requests.index', $matchingFilters))
            ->assertOk()
            ->assertSee(route('admin.letter-requests.index', $matchingFilters + ['page' => 2]));

        $firstPage->assertSeeInOrder([
            'Pemohon Halaman 12',
            'Pemohon Halaman 11',
            'Pemohon Halaman 10',
            'Pemohon Halaman 09',
            'Pemohon Halaman 08',
            'Pemohon Halaman 07',
            'Pemohon Halaman 06',
            'Pemohon Halaman 05',
            'Pemohon Halaman 04',
            'Pemohon Halaman 03',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.index', $matchingFilters + ['page' => 2]))
            ->assertOk()
            ->assertSeeInOrder([
                'Pemohon Halaman 02',
                'Pemohon Halaman 01',
            ])
            ->assertDontSee('Pemohon Halaman 03');
    }

    public function test_admin_letter_request_index_query_count_is_constant_for_one_ten_and_fifteen_rows(): void
    {
        $admin = $this->createAdmin();
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
        $isRecordingQueries = false;
        $queryCount = 0;
        $queryCounts = [];

        DB::listen(function (QueryExecuted $queryExecuted) use (&$isRecordingQueries, &$queryCount): void {
            if ($isRecordingQueries) {
                $queryCount++;
            }
        });

        for ($index = 1; $index <= 15; $index++) {
            $this->createIndexRequest(
                $letterType,
                'Pemohon Query '.$index,
                LetterRequestStatus::Disetujui,
            );

            if (in_array($index, [1, 10, 15], true)) {
                $queryCount = 0;
                $isRecordingQueries = true;

                $this->actingAs($admin)
                    ->get(route('admin.letter-requests.index'))
                    ->assertOk();

                $isRecordingQueries = false;
                $queryCounts[$index] = $queryCount;
            }
        }

        $this->assertSame(
            [7, 7, 7],
            array_values($queryCounts),
            'Index query counts by row count: '.json_encode($queryCounts),
        );
    }

    public function test_admin_letter_request_index_handles_long_labels_missing_number_and_no_attachments(): void
    {
        $admin = $this->createAdmin();
        $longName = 'Nama Pemohon '.str_repeat('N', 210);
        $longTypeName = 'Surat Keterangan '.str_repeat('Jenis', 40);
        $letterType = LetterType::create([
            'name' => $longTypeName,
        ]);
        $letterRequest = $this->createIndexRequest(
            $letterType,
            $longName,
            LetterRequestStatus::SedangDitinjau,
            ['letter_number' => null, 'attachment' => null],
        );

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.index'))
            ->assertOk()
            ->assertSee($longName)
            ->assertSee($longTypeName)
            ->assertSee('>-</td>', false)
            ->assertSee('Proses');

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.show', $letterRequest))
            ->assertOk()
            ->assertSee('Tidak ada lampiran');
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

    public function test_admin_letter_details_show_direct_actions_for_legacy_review_status(): void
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
        $letterRequest->status = LetterRequestStatus::SedangDitinjau;
        $letterRequest->save();

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.show', $letterRequest))
            ->assertOk()
            ->assertSee('name="status" value="perlu_perbaikan"', false)
            ->assertSee('name="status" value="disetujui"', false)
            ->assertSee('name="status" value="ditolak"', false)
            ->assertDontSee('name="status" value="sedang_ditinjau"', false);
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

    public function test_admin_can_keep_existing_transition_to_legacy_review_status(): void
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
            ->patch(route('admin.letter-requests.status', $letterRequest), [
                'status' => LetterRequestStatus::SedangDitinjau->value,
            ])
            ->assertRedirect(route('admin.letter-requests.show', $letterRequest));

        $this->assertSame(LetterRequestStatus::SedangDitinjau, $letterRequest->fresh()->status);
        $this->assertDatabaseHas('request_logs', [
            'letter_request_id' => $letterRequest->id,
            'user_id' => $admin->id,
            'status' => LetterRequestStatus::SedangDitinjau->value,
        ]);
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
            ->get(route('admin.letter-requests.pdf.preview', $letterRequest))
            ->assertForbidden();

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

    #[DataProvider('processableStatuses')]
    public function test_admin_can_process_each_action_from_submitted_or_legacy_review_status(
        LetterRequestStatus $originStatus,
        LetterRequestStatus $status,
        ?string $note,
    ): void {
        $admin = $this->createAdmin();
        $warga = User::factory()->create();
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => LetterType::create([
                'name' => 'Surat Keterangan Domisili',
            ])->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = $originStatus;
        $letterRequest->save();

        $this->actingAs($admin)
            ->patch(route('admin.letter-requests.status', $letterRequest), [
                'status' => $status->value,
                'admin_note' => $note,
            ])
            ->assertRedirect(route('admin.letter-requests.show', $letterRequest));

        $this->assertSame($status, $letterRequest->fresh()->status);
        $this->assertDatabaseHas('request_logs', [
            'letter_request_id' => $letterRequest->id,
            'user_id' => $admin->id,
            'status' => $status->value,
            'note' => $note,
        ]);

        if ($status === LetterRequestStatus::Disetujui) {
            $this->assertNotNull($letterRequest->fresh()->letter_number);
            $this->assertNotNull($letterRequest->fresh()->approved_at);
        }
    }

    public static function processableStatuses(): array
    {
        return [
            'diajukan ke perlu perbaikan' => [
                LetterRequestStatus::Diajukan,
                LetterRequestStatus::PerluPerbaikan,
                'Lampiran belum jelas.',
            ],
            'diajukan ke disetujui' => [
                LetterRequestStatus::Diajukan,
                LetterRequestStatus::Disetujui,
                null,
            ],
            'diajukan ke ditolak' => [
                LetterRequestStatus::Diajukan,
                LetterRequestStatus::Ditolak,
                'Data pengajuan tidak sesuai.',
            ],
            'sedang ditinjau ke perlu perbaikan' => [
                LetterRequestStatus::SedangDitinjau,
                LetterRequestStatus::PerluPerbaikan,
                'Lampiran belum jelas.',
            ],
            'sedang ditinjau ke disetujui' => [
                LetterRequestStatus::SedangDitinjau,
                LetterRequestStatus::Disetujui,
                null,
            ],
            'sedang ditinjau ke ditolak' => [
                LetterRequestStatus::SedangDitinjau,
                LetterRequestStatus::Ditolak,
                'Data pengajuan tidak sesuai.',
            ],
        ];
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
        $this->actingAs($admin)
            ->from(route('admin.letter-requests.show', $letterRequest))
            ->patch(route('admin.letter-requests.status', $letterRequest), [
                'status' => $status->value,
            ])
            ->assertRedirect(route('admin.letter-requests.show', $letterRequest))
            ->assertSessionHasErrors([
                'admin_note' => 'Catatan admin wajib diisi ketika meminta perbaikan atau menolak pengajuan.',
            ]);

        $this->assertSame(LetterRequestStatus::Diajukan, $letterRequest->fresh()->status);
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
        $letterRequest->status = LetterRequestStatus::Disetujui;
        $letterRequest->save();

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.show', $letterRequest))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.pdf.preview', $letterRequest))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.letter-requests.pdf', $letterRequest))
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

    /**
     * @param  array<string, mixed>  $requestAttributes
     * @param  array<string, mixed>  $userAttributes
     */
    private function createIndexRequest(
        LetterType $letterType,
        string $name,
        LetterRequestStatus $status = LetterRequestStatus::Diajukan,
        array $requestAttributes = [],
        array $userAttributes = [],
    ): LetterRequest {
        $user = User::factory()->create(['name' => $name] + $userAttributes);
        $letterRequest = $user->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => $requestAttributes['purpose'] ?? 'Mengurus surat keterangan.',
        ]);
        $letterRequest->forceFill(['status' => $status] + $requestAttributes)->saveQuietly();

        return $letterRequest;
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
}

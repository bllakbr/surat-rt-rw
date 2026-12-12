<?php

namespace Tests\Feature\Admin;

use App\Enums\LetterRequestStatus;
use App\Models\LetterType;
use App\Models\User;
use Database\Seeders\LetterTypeSeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LetterTypeManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_letter_type_seeder_updates_existing_types_and_is_idempotent(): void
    {
        $legacyType = LetterType::create([
            'name' => 'Surat Pengantar KTP',
            'slug' => 'surat-pengantar-ktp',
        ]);

        $this->seed(LetterTypeSeeder::class);
        $this->seed(LetterTypeSeeder::class);

        $this->assertDatabaseCount('letter_types', 9);
        $this->assertDatabaseHas('letter_types', [
            'id' => $legacyType->id,
            'slug' => 'surat-pengantar-untuk-pembuatan-ktp-kk',
            'name' => 'Surat Pengantar untuk Pembuatan KTP/KK',
            'is_active' => true,
        ]);
        $this->assertSame(
            9,
            LetterType::query()->where('is_active', true)->count(),
        );
    }

    public function test_admin_can_manage_and_deactivate_a_used_letter_type(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $typeData = [
            'name' => 'Surat Keterangan Domisili',
            'description' => 'Menerangkan alamat tinggal.',
            'is_active' => '1',
            'template_body' => 'Surat untuk {{nama}} di {{alamat}}.',
            'additional_fields' => [
                ['label' => 'Lama Tinggal', 'type' => 'text', 'required' => '1'],
            ],
            'required_attachments' => [
                ['label' => 'Foto KTP'],
            ],
            'validity_days' => '90',
        ];

        $this->actingAs($admin)
            ->post(route('admin.letter-types.store'), $typeData)
            ->assertRedirect(route('admin.letter-types.index'));

        $letterType = LetterType::query()->sole();

        $this->assertSame('surat-keterangan-domisili', $letterType->slug);
        $this->assertSame('Lama Tinggal', $letterType->additional_fields[0]['label']);
        $this->assertSame('foto_ktp', $letterType->required_attachments[0]['key']);
        $this->assertSame(90, $letterType->validity_days);

        $typeData['name'] = 'Surat Keterangan Domisili Baru';
        $typeData['description'] = 'Deskripsi diperbarui.';
        $typeData['template_body'] = 'Template diperbarui untuk {{nama}}.';

        $this->actingAs($admin)
            ->put(route('admin.letter-types.update', $letterType), $typeData)
            ->assertRedirect(route('admin.letter-types.index'));

        $letterType->refresh();
        $this->assertSame('surat-keterangan-domisili-baru', $letterType->slug);
        $this->assertSame('Template diperbarui untuk {{nama}}.', $letterType->template_body);

        $this->actingAs($admin)
            ->get(route('admin.letter-types.edit', $letterType))
            ->assertOk()
            ->assertSee('Pratinjau template')
            ->assertSee('Template diperbarui untuk {{nama}}.');

        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
        ]);
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus administrasi domisili.',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.letter-types.destroy', $letterType))
            ->assertSessionHas('error');

        $this->assertModelExists($letterType);

        $this->actingAs($admin)
            ->patch(route('admin.letter-types.status', $letterType))
            ->assertRedirect(route('admin.letter-types.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('letter_types', [
            'id' => $letterType->id,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('letter_requests', [
            'id' => $letterRequest->id,
            'letter_type_id' => $letterType->id,
        ]);
    }

    public function test_admin_can_delete_a_letter_type_without_requests(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $letterType = LetterType::create([
            'name' => 'Surat Tanpa Pengajuan',
            'slug' => 'surat-tanpa-pengajuan',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.letter-types.index'))
            ->assertOk()
            ->assertSee('Hapus')
            ->assertSee('action="'.route('admin.letter-types.destroy', $letterType).'"', false);

        $this->actingAs($admin)
            ->delete(route('admin.letter-types.destroy', $letterType))
            ->assertRedirect(route('admin.letter-types.index'))
            ->assertSessionHas('success', 'Jenis surat berhasil dihapus.');

        $this->assertModelMissing($letterType);
    }

    public function test_index_shows_an_empty_state_when_no_letter_types_exist(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.letter-types.index'))
            ->assertOk()
            ->assertSee('Belum ada jenis surat.')
            ->assertSee(route('admin.letter-types.create'), false);
    }

    public function test_index_keeps_long_names_and_descriptions_within_clamped_cells(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $name = str_repeat('Jenis surat panjang ', 12);
        $description = str_repeat('Deskripsi panjang untuk diuji ', 16);
        LetterType::create([
            'name' => $name,
            'slug' => 'jenis-surat-panjang',
            'description' => $description,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.letter-types.index'))
            ->assertOk()
            ->assertSee($name)
            ->assertSee($description)
            ->assertSee('line-clamp-2', false);
    }

    public function test_admin_cannot_delete_a_type_if_a_request_is_created_after_the_list_loads(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
        ]);
        $letterType = LetterType::create([
            'name' => 'Surat Berlomba',
            'slug' => 'surat-berlomba',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.letter-types.index'))
            ->assertOk();

        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Pengajuan masuk setelah halaman dimuat.',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.letter-types.destroy', $letterType))
            ->assertRedirect(route('admin.letter-types.index'))
            ->assertSessionHas('error');

        $this->assertModelExists($letterType);
        $this->assertModelExists($letterRequest);
    }

    public function test_index_shows_active_and_inactive_actions_with_accessible_labels(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        LetterType::create([
            'name' => 'Surat Aktif',
            'slug' => 'surat-aktif',
        ]);
        LetterType::create([
            'name' => 'Surat Nonaktif',
            'slug' => 'surat-nonaktif',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.letter-types.index'))
            ->assertOk()
            ->assertSee('Nonaktifkan')
            ->assertSee('Aktifkan')
            ->assertSee('aria-label="Aksi untuk Surat Aktif"', false)
            ->assertSee('aria-label="Aksi untuk Surat Nonaktif"', false);
    }

    public function test_index_displays_request_count_and_link_to_filtered_requests(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
        ]);
        $letterType = LetterType::create([
            'name' => 'Surat dengan Dua Pengajuan',
            'slug' => 'surat-dengan-dua-pengajuan',
        ]);
        LetterType::create([
            'name' => 'Surat Kosong',
            'slug' => 'surat-kosong',
        ]);
        $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Pengajuan pertama.',
        ]);
        $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Pengajuan kedua.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.letter-types.index'))
            ->assertOk()
            ->assertSee('2 pengajuan')
            ->assertSee('Belum ada')
            ->assertSee(route('admin.letter-requests.index', ['letter_type_id' => $letterType->id]), false);
    }

    #[DataProvider('letterTypeCounts')]
    public function test_index_uses_a_constant_number_of_database_queries(int $letterTypeCount): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        for ($index = 1; $index <= $letterTypeCount; $index++) {
            LetterType::create([
                'name' => "Surat {$index}",
                'slug' => "surat-{$index}",
            ]);
        }
        $queries = [];
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $this->actingAs($admin)
            ->get(route('admin.letter-types.index'))
            ->assertOk();

        $this->assertCount(3, $queries);
    }

    public static function letterTypeCounts(): array
    {
        return [
            'one type' => [1],
            'ten types' => [10],
            'fifteen types' => [15],
        ];
    }

    #[DataProvider('letterRequestStatuses')]
    public function test_admin_cannot_delete_letter_type_with_request_in_any_status(
        LetterRequestStatus $status,
    ): void {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
        ]);
        $letterType = LetterType::create([
            'name' => 'Surat '.$status->value,
            'slug' => 'surat-'.$status->value,
            'is_active' => false,
        ]);
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Pengujian aturan hapus.',
        ]);
        $letterRequest->forceFill([
            'status' => $status,
        ])->saveQuietly();

        $this->actingAs($admin)
            ->delete(route('admin.letter-types.destroy', $letterType))
            ->assertRedirect(route('admin.letter-types.index'))
            ->assertSessionHas(
                'error',
                "Jenis surat \"{$letterType->name}\" sudah memiliki pengajuan. Nonaktifkan jenis surat ini, jangan menghapusnya.",
            );

        $this->actingAs($admin)
            ->get(route('admin.letter-types.index'))
            ->assertOk()
            ->assertSee('aria-disabled="true"', false)
            ->assertSee('Tidak bisa dihapus: dipakai 1 pengajuan. Nonaktifkan saja.')
            ->assertSee('Nonaktif')
            ->assertSee('Aktifkan')
            ->assertDontSee('action="'.route('admin.letter-types.destroy', $letterType).'"', false);

        $this->assertModelExists($letterType);
        $this->assertModelExists($letterRequest);
    }

    public static function letterRequestStatuses(): array
    {
        return [
            'diajukan' => [LetterRequestStatus::Diajukan],
            'sedang ditinjau' => [LetterRequestStatus::SedangDitinjau],
            'perlu perbaikan' => [LetterRequestStatus::PerluPerbaikan],
            'disetujui' => [LetterRequestStatus::Disetujui],
            'selesai' => [LetterRequestStatus::Selesai],
            'ditolak' => [LetterRequestStatus::Ditolak],
            'dibatalkan' => [LetterRequestStatus::Dibatalkan],
        ];
    }

    public function test_non_admin_cannot_delete_letter_type(): void
    {
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
        ]);
        $letterType = LetterType::create([
            'name' => 'Surat Untuk Pengujian Otorisasi',
            'slug' => 'surat-untuk-pengujian-otorisasi',
        ]);

        $this->actingAs($warga)
            ->delete(route('admin.letter-types.destroy', $letterType))
            ->assertForbidden();

        $this->assertModelExists($letterType);
    }

    public function test_dashboard_counts_only_active_letter_types(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        LetterType::create([
            'name' => 'Surat Keterangan Domisili',
            'slug' => 'surat-keterangan-domisili',
        ]);
        LetterType::create([
            'name' => 'Surat Keterangan Usaha',
            'slug' => 'surat-keterangan-usaha',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('1 Jenis');
    }
}

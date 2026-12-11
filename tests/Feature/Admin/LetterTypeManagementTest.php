<?php

namespace Tests\Feature\Admin;

use App\Models\LetterType;
use App\Models\User;
use Database\Seeders\LetterTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

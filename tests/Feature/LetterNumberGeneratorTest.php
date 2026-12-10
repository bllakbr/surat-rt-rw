<?php

namespace Tests\Feature;

use App\Enums\LetterRequestStatus;
use App\Models\LetterType;
use App\Models\RtRwSetting;
use App\Models\User;
use App\Services\LetterNumberGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LetterNumberGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_number_format_is_sequential_and_resets_each_year(): void
    {
        $warga = User::factory()->create([
            'role' => User::ROLE_WARGA,
            'rt' => '09',
            'rw' => '08',
        ]);
        $letterType = LetterType::create([
            'name' => 'Surat Keterangan Domisili',
        ]);
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Mengurus administrasi domisili.',
        ]);
        $existingRequest = $warga->letterRequests()->create([
            'letter_type_id' => $letterType->id,
            'purpose' => 'Pengajuan lama yang sudah memiliki nomor.',
        ]);
        $existingRequest->status = LetterRequestStatus::Disetujui;
        $existingRequest->letter_number = '0001/RT.05/RW.02/XII/2026';
        $existingRequest->approved_at = '2026-12-01 10:00:00';
        $existingRequest->save();
        RtRwSetting::create([
            'rt_name' => '05',
            'rw_name' => '02',
            'kelurahan' => 'Sejahtera',
            'kecamatan' => 'Makmur',
            'kota' => 'Bandung',
            'provinsi' => 'Jawa Barat',
            'secretariat_address' => 'Jl. Sekretariat No. 1',
            'postal_code' => '40111',
            'whatsapp' => '081234567890',
            'rt_signer_name' => 'Ahmad',
            'rt_signer_position' => 'Ketua RT',
            'letter_number_format' => '{urut:4}/RT.{rt}/RW.{rw}/{bulan_romawi}/{tahun}',
        ]);
        $generator = app(LetterNumberGenerator::class);

        $this->travelTo('2026-12-11 10:00:00');
        $first = $generator->generate($letterRequest);
        $second = $generator->generate($letterRequest);

        $this->travelTo('2027-01-01 10:00:00');
        $nextYear = $generator->generate($letterRequest);

        $this->assertSame('0002/RT.05/RW.02/XII/2026', $first);
        $this->assertSame('0003/RT.05/RW.02/XII/2026', $second);
        $this->assertSame('0001/RT.05/RW.02/I/2027', $nextYear);
        $this->assertDatabaseHas('letter_number_counters', [
            'year' => 2026,
            'last_number' => 3,
        ]);
        $this->assertDatabaseHas('letter_number_counters', [
            'year' => 2027,
            'last_number' => 1,
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Enums\LetterRequestStatus;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\User;
use App\Services\LetterNumberGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Demo data cannot be seeded in production.');
        }

        $demoPassword = config('seeding.demo_password');

        if (! is_string($demoPassword) || strlen($demoPassword) < 16) {
            throw new RuntimeException('Set a SEED_DEMO_PASSWORD of at least 16 characters before running DemoDataSeeder.');
        }

        $admin = User::where('role', User::ROLE_ADMIN)->first();

        if ($admin === null) {
            throw new RuntimeException('Run AdminSeeder before DemoDataSeeder.');
        }

        $letterNumberGenerator = app(LetterNumberGenerator::class);

        $wargaUtama = User::firstOrCreate(
            ['email' => 'warga.utama@example.test'],
            [
                'name' => 'Warga Contoh Utama',
                'password' => Hash::make($demoPassword),
                'role' => User::ROLE_WARGA,
                'nik' => '0000000000000001',
                'no_hp' => '080000000001',
                'alamat' => 'Alamat Contoh 1',
                'rt' => '004',
                'rw' => '006',
            ]
        );

        // 3. Warga Tambahan untuk Variasi Data
        $wargaList = [
            [
                'email' => 'warga.satu@example.test',
                'name' => 'Warga Contoh Satu',
                'password' => Hash::make($demoPassword),
                'role' => User::ROLE_WARGA,
                'nik' => '0000000000000002',
                'no_hp' => '080000000002',
                'alamat' => 'Alamat Contoh 2',
                'rt' => '002',
                'rw' => '006',
            ],
            [
                'email' => 'warga.dua@example.test',
                'name' => 'Warga Contoh Dua',
                'password' => Hash::make($demoPassword),
                'role' => User::ROLE_WARGA,
                'nik' => '0000000000000003',
                'no_hp' => '080000000003',
                'alamat' => 'Alamat Contoh 3',
                'rt' => '001',
                'rw' => '006',
            ],
            [
                'email' => 'warga.tiga@example.test',
                'name' => 'Warga Contoh Tiga',
                'password' => Hash::make($demoPassword),
                'role' => User::ROLE_WARGA,
                'nik' => '0000000000000004',
                'no_hp' => '080000000004',
                'alamat' => 'Alamat Contoh 4',
                'rt' => '003',
                'rw' => '006',
            ],
        ];

        $wargaEntities = [];
        foreach ($wargaList as $data) {
            $wargaEntities[] = User::firstOrCreate(['email' => $data['email']], $data);
        }

        // 4. Pastikan Master Jenis Surat Tersedia
        $types = LetterType::all();
        if ($types->isEmpty()) {
            $this->call(LetterTypeSeeder::class);
            $types = LetterType::all();
        }

        $typeDomisili = $types->firstWhere('name', 'Surat Keterangan Domisili') ?? $types->first();
        $typeSKCK = $types->firstWhere('name', 'Surat Pengantar SKCK') ?? $types->first();
        $typeSKTM = $types->firstWhere('name', 'Surat Keterangan Tidak Mampu') ?? $types->first();
        $typeKTP = $types->firstWhere('name', 'Surat Pengantar KTP') ?? $types->first();

        // 5. Data Pengajuan Surat Contoh dengan Variasi Status Lengkap

        // Skenario A: Status "diajukan".
        $req1 = LetterRequest::firstOrCreate(
            [
                'user_id' => $wargaEntities[0]->id,
                'letter_type_id' => $typeDomisili->id,
                'purpose' => 'Untuk kelengkapan berkas pendaftaran sekolah anak (PPDB SMA Negeri 1 Jakarta).',
            ],
            [
                'admin_note' => null,
                'letter_number' => null,
                'approved_at' => null,
            ]
        );
        $req1->status = LetterRequestStatus::Diajukan;
        $req1->save();
        if ($req1->requestLogs()->count() === 0) {
            $req1->requestLogs()->forceCreate([
                'user_id' => $wargaEntities[0]->id,
                'status' => LetterRequestStatus::Diajukan,
                'note' => 'Pengajuan dibuat oleh warga.',
            ]);
        }

        // Skenario B: Status "sedang_ditinjau".
        $req2 = LetterRequest::firstOrCreate(
            [
                'user_id' => $wargaEntities[1]->id,
                'letter_type_id' => $typeSKCK->id,
                'purpose' => 'Persyaratan administrasi melamar pekerjaan sebagai staf logistik di BUMN.',
            ],
            [
                'admin_note' => 'Berkas KTP dan bukti KK sudah sesuai, menunggu persetujuan ketua.',
                'letter_number' => null,
                'approved_at' => null,
            ]
        );
        $req2->status = LetterRequestStatus::SedangDitinjau;
        $req2->save();
        if ($req2->requestLogs()->count() === 0) {
            $req2->requestLogs()->forceCreate([
                'user_id' => $wargaEntities[1]->id,
                'status' => LetterRequestStatus::Diajukan,
                'note' => null,
            ]);
            $req2->requestLogs()->forceCreate([
                'user_id' => $admin->id,
                'status' => LetterRequestStatus::SedangDitinjau,
                'note' => 'Berkas telah diverifikasi oleh pengurus RT.',
            ]);
        }

        // Skenario C: Status "disetujui".
        $req3 = LetterRequest::firstOrCreate(
            [
                'user_id' => $wargaEntities[2]->id,
                'letter_type_id' => $typeSKTM->id,
                'purpose' => 'Pengajuan beasiswa KIP Kuliah di universitas negeri semester ganjil.',
            ],
            [
                'admin_note' => 'Kondisi ekonomi keluarga telah divalidasi sesuai kriteria.',
                'approved_at' => now()->subDays(1),
            ]
        );
        $req3->status = LetterRequestStatus::Disetujui;
        $req3->save();
        if (empty($req3->letter_number)) {
            $req3->letter_number = $letterNumberGenerator->generate($req3);
            $req3->approved_at = now()->subDays(1);
            $req3->save();
        }
        if ($req3->requestLogs()->count() === 0) {
            $req3->requestLogs()->forceCreate([
                'user_id' => $wargaEntities[2]->id,
                'status' => LetterRequestStatus::Diajukan,
                'note' => null,
            ]);
            $req3->requestLogs()->forceCreate([
                'user_id' => $admin->id,
                'status' => LetterRequestStatus::SedangDitinjau,
                'note' => 'Berkas lengkap dan sesuai.',
            ]);
            $req3->requestLogs()->forceCreate([
                'user_id' => $admin->id,
                'status' => LetterRequestStatus::Disetujui,
                'note' => 'Surat disetujui dan nomor resmi diterbitkan.',
            ]);
        }

        // Skenario D: Status "ditolak".
        $req4 = LetterRequest::firstOrCreate(
            [
                'user_id' => $wargaEntities[0]->id,
                'letter_type_id' => $typeKTP->id,
                'purpose' => 'Penggantian KTP lama yang hilang saat perjalanan dinas.',
            ],
            [
                'admin_note' => 'Surat kehilangan dari kantor polisi belum dilampirkan. Mohon ajukan kembali dengan melampirkan berkas laporan kehilangan.',
                'letter_number' => null,
                'approved_at' => null,
            ]
        );
        $req4->status = LetterRequestStatus::Ditolak;
        $req4->save();
        if ($req4->requestLogs()->count() === 0) {
            $req4->requestLogs()->forceCreate([
                'user_id' => $wargaEntities[0]->id,
                'status' => LetterRequestStatus::Diajukan,
                'note' => null,
            ]);
            $req4->requestLogs()->forceCreate([
                'user_id' => $admin->id,
                'status' => LetterRequestStatus::SedangDitinjau,
                'note' => 'Pengecekan kelengkapan lampiran.',
            ]);
            $req4->requestLogs()->forceCreate([
                'user_id' => $admin->id,
                'status' => LetterRequestStatus::Ditolak,
                'note' => 'Surat kehilangan dari kantor polisi belum dilampirkan. Mohon ajukan kembali dengan melampirkan berkas laporan kehilangan.',
            ]);
        }

        // Skenario E: Surat diajukan baru untuk warga utama.
        $req5 = LetterRequest::firstOrCreate(
            [
                'user_id' => $wargaUtama->id,
                'letter_type_id' => $typeKTP->id,
                'purpose' => 'Pengurusan perubahan data status perkawinan pada KTP elektronik.',
            ],
            [
                'admin_note' => null,
                'letter_number' => null,
                'approved_at' => null,
            ]
        );
        $req5->status = LetterRequestStatus::Diajukan;
        $req5->save();
        if ($req5->requestLogs()->count() === 0) {
            $req5->requestLogs()->forceCreate([
                'user_id' => $wargaUtama->id,
                'status' => LetterRequestStatus::Diajukan,
                'note' => 'Pengajuan baru oleh warga.',
            ]);
        }

        // Pastikan seluruh surat yang berstatus disetujui memiliki nomor surat resmi
        $approvedWithoutNumber = LetterRequest::where('status', LetterRequestStatus::Disetujui->value)
            ->whereNull('letter_number')
            ->get();
        foreach ($approvedWithoutNumber as $unNumbered) {
            $unNumbered->letter_number = $letterNumberGenerator->generate($unNumbered);
            $unNumbered->approved_at = $unNumbered->approved_at ?? now();
            $unNumbered->save();
        }
    }
}

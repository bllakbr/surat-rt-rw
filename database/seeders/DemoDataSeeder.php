<?php

namespace Database\Seeders;

use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pastikan Admin Dev Tersedia
        $admin = User::firstOrCreate(
            ['email' => 'admin@suratrt.test'],
            [
                'name'     => 'Pengurus RT/RW',
                'password' => Hash::make('admin12345'),
                'role'     => User::ROLE_ADMIN,
                'alamat'   => 'Kantor Sekretariat RT 04 / RW 06',
                'rt'       => '004',
                'rw'       => '006',
                'no_hp'    => '081200000001',
                'nik'      => '3201010101800001',
            ]
        );

        // 2. Pastikan Warga Utama Tersedia
        $wargaUtama = User::firstOrCreate(
            ['email' => 'tes@contoh.com'],
            [
                'name'     => 'Bilal Akbar Fadhlurrahman',
                'password' => Hash::make('password123'),
                'role'     => User::ROLE_WARGA,
                'nik'      => '3201012304980001',
                'no_hp'    => '081234567890',
                'alamat'   => 'Jl. Kenanga No. 12, Kelurahan Sejahtera',
                'rt'       => '004',
                'rw'       => '006',
            ]
        );

        // 3. Warga Tambahan untuk Variasi Data
        $wargaList = [
            [
                'email'    => 'siti.aminah@contoh.com',
                'name'     => 'Siti Aminah',
                'password' => Hash::make('password123'),
                'role'     => User::ROLE_WARGA,
                'nik'      => '3201016508920002',
                'no_hp'    => '081398765432',
                'alamat'   => 'Jl. Melati Blok C No. 5, Kelurahan Sejahtera',
                'rt'       => '002',
                'rw'       => '006',
            ],
            [
                'email'    => 'budi.santoso@contoh.com',
                'name'     => 'Budi Santoso',
                'password' => Hash::make('password123'),
                'role'     => User::ROLE_WARGA,
                'nik'      => '3201011503850003',
                'no_hp'    => '085611223344',
                'alamat'   => 'Jl. Mawar No. 88, Kelurahan Sejahtera',
                'rt'       => '001',
                'rw'       => '006',
            ],
            [
                'email'    => 'dewi.lestari@contoh.com',
                'name'     => 'Dewi Lestari',
                'password' => Hash::make('password123'),
                'role'     => User::ROLE_WARGA,
                'nik'      => '3201015011950004',
                'no_hp'    => '087855667788',
                'alamat'   => 'Gg. Dahlia II No. 3, Kelurahan Sejahtera',
                'rt'       => '003',
                'rw'       => '006',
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
        $typeSKCK     = $types->firstWhere('name', 'Surat Pengantar SKCK') ?? $types->first();
        $typeSKTM     = $types->firstWhere('name', 'Surat Keterangan Tidak Mampu') ?? $types->first();
        $typeKTP      = $types->firstWhere('name', 'Surat Pengantar KTP') ?? $types->first();

        // 5. Data Pengajuan Surat Contoh dengan Variasi Status Lengkap
        
        // Skenario A: Status "diajukan" (Warga: Siti Aminah)
        $req1 = LetterRequest::firstOrCreate(
            [
                'user_id'        => $wargaEntities[0]->id,
                'letter_type_id' => $typeDomisili->id,
                'purpose'        => 'Untuk kelengkapan berkas pendaftaran sekolah anak (PPDB SMA Negeri 1 Jakarta).',
            ],
            [
                'status'        => LetterRequest::STATUS_DIAJUKAN,
                'admin_note'    => null,
                'letter_number' => null,
                'approved_at'   => null,
            ]
        );
        if ($req1->requestLogs()->count() === 0) {
            $req1->requestLogs()->forceCreate([
                'user_id' => $wargaEntities[0]->id,
                'status'  => LetterRequest::STATUS_DIAJUKAN,
                'note'    => 'Pengajuan dibuat oleh warga.',
            ]);
        }

        // Skenario B: Status "diverifikasi" (Warga: Budi Santoso)
        $req2 = LetterRequest::firstOrCreate(
            [
                'user_id'        => $wargaEntities[1]->id,
                'letter_type_id' => $typeSKCK->id,
                'purpose'        => 'Persyaratan administrasi melamar pekerjaan sebagai staf logistik di BUMN.',
            ],
            [
                'status'        => LetterRequest::STATUS_DIVERIFIKASI,
                'admin_note'    => 'Berkas KTP dan bukti KK sudah sesuai, menunggu persetujuan ketua.',
                'letter_number' => null,
                'approved_at'   => null,
            ]
        );
        if ($req2->requestLogs()->count() === 0) {
            $req2->requestLogs()->forceCreate([
                'user_id' => $wargaEntities[1]->id,
                'status'  => LetterRequest::STATUS_DIAJUKAN,
                'note'    => null,
            ]);
            $req2->requestLogs()->forceCreate([
                'user_id' => $admin->id,
                'status'  => LetterRequest::STATUS_DIVERIFIKASI,
                'note'    => 'Berkas telah diverifikasi oleh pengurus RT.',
            ]);
        }

        // Skenario C: Status "disetujui" (Warga: Dewi Lestari)
        $req3 = LetterRequest::firstOrCreate(
            [
                'user_id'        => $wargaEntities[2]->id,
                'letter_type_id' => $typeSKTM->id,
                'purpose'        => 'Pengajuan beasiswa KIP Kuliah di universitas negeri semester ganjil.',
            ],
            [
                'status'        => LetterRequest::STATUS_DISETUJUI,
                'admin_note'    => 'Kondisi ekonomi keluarga telah divalidasi sesuai kriteria.',
                'approved_at'   => now()->subDays(1),
            ]
        );
        if (empty($req3->letter_number)) {
            $req3->letter_number = LetterRequest::generateLetterNumber($req3);
            $req3->approved_at = now()->subDays(1);
            $req3->save();
        }
        if ($req3->requestLogs()->count() === 0) {
            $req3->requestLogs()->forceCreate([
                'user_id' => $wargaEntities[2]->id,
                'status'  => LetterRequest::STATUS_DIAJUKAN,
                'note'    => null,
            ]);
            $req3->requestLogs()->forceCreate([
                'user_id' => $admin->id,
                'status'  => LetterRequest::STATUS_DIVERIFIKASI,
                'note'    => 'Berkas lengkap dan sesuai.',
            ]);
            $req3->requestLogs()->forceCreate([
                'user_id' => $admin->id,
                'status'  => LetterRequest::STATUS_DISETUJUI,
                'note'    => 'Surat disetujui dan nomor resmi diterbitkan.',
            ]);
        }

        // Skenario D: Status "ditolak" (Warga: Siti Aminah)
        $req4 = LetterRequest::firstOrCreate(
            [
                'user_id'        => $wargaEntities[0]->id,
                'letter_type_id' => $typeKTP->id,
                'purpose'        => 'Penggantian KTP lama yang hilang saat perjalanan dinas.',
            ],
            [
                'status'        => LetterRequest::STATUS_DITOLAK,
                'admin_note'    => 'Surat kehilangan dari kantor polisi belum dilampirkan. Mohon ajukan kembali dengan melampirkan berkas laporan kehilangan.',
                'letter_number' => null,
                'approved_at'   => null,
            ]
        );
        if ($req4->requestLogs()->count() === 0) {
            $req4->requestLogs()->forceCreate([
                'user_id' => $wargaEntities[0]->id,
                'status'  => LetterRequest::STATUS_DIAJUKAN,
                'note'    => null,
            ]);
            $req4->requestLogs()->forceCreate([
                'user_id' => $admin->id,
                'status'  => LetterRequest::STATUS_DIVERIFIKASI,
                'note'    => 'Pengecekan kelengkapan lampiran.',
            ]);
            $req4->requestLogs()->forceCreate([
                'user_id' => $admin->id,
                'status'  => LetterRequest::STATUS_DITOLAK,
                'note'    => 'Surat kehilangan dari kantor polisi belum dilampirkan. Mohon ajukan kembali dengan melampirkan berkas laporan kehilangan.',
            ]);
        }

        // Skenario E: Surat Diajukan Baru untuk Akun Warga Utama (Bilal)
        $req5 = LetterRequest::firstOrCreate(
            [
                'user_id'        => $wargaUtama->id,
                'letter_type_id' => $typeKTP->id,
                'purpose'        => 'Pengurusan perubahan data status perkawinan pada KTP elektronik.',
            ],
            [
                'status'        => LetterRequest::STATUS_DIAJUKAN,
                'admin_note'    => null,
                'letter_number' => null,
                'approved_at'   => null,
            ]
        );
        if ($req5->requestLogs()->count() === 0) {
            $req5->requestLogs()->forceCreate([
                'user_id' => $wargaUtama->id,
                'status'  => LetterRequest::STATUS_DIAJUKAN,
                'note'    => 'Pengajuan baru oleh warga.',
            ]);
        }

        // Pastikan seluruh surat yang berstatus disetujui memiliki nomor surat resmi
        $approvedWithoutNumber = LetterRequest::where('status', LetterRequest::STATUS_DISETUJUI)
            ->whereNull('letter_number')
            ->get();
        foreach ($approvedWithoutNumber as $unNumbered) {
            $unNumbered->letter_number = LetterRequest::generateLetterNumber($unNumbered);
            $unNumbered->approved_at = $unNumbered->approved_at ?? now();
            $unNumbered->save();
        }
    }
}

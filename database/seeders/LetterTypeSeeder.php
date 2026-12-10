<?php

namespace Database\Seeders;

use App\Models\LetterType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LetterTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'name' => 'Surat Pengantar untuk Pembuatan KTP/KK',
                'description' => 'Surat pengantar untuk pengurusan pembuatan atau perubahan KTP dan Kartu Keluarga.',
                'template_body' => 'Dengan ini kami menerangkan bahwa {{nama}}, NIK {{nik}}, beralamat di {{alamat}}, mengajukan pengantar untuk pembuatan atau perubahan KTP/KK. Keperluan: {{keperluan}}. Nomor surat: {{nomor_surat}}. Tanggal: {{tanggal}}.',
                'additional_fields' => [
                    ['key' => 'nomor_kk', 'label' => 'Nomor Kartu Keluarga', 'type' => 'text', 'required' => false],
                    ['key' => 'jenis_pengurusan', 'label' => 'Jenis Pengurusan', 'type' => 'text', 'required' => true],
                ],
                'required_attachments' => [
                    ['key' => 'foto_ktp', 'label' => 'Foto KTP'],
                    ['key' => 'foto_kk', 'label' => 'Foto Kartu Keluarga'],
                ],
                'legacy_names' => ['Surat Pengantar KTP'],
            ],
            [
                'name' => 'Surat Keterangan Domisili',
                'description' => 'Menerangkan bahwa warga benar tinggal di alamat tertentu di lingkungan RT/RW.',
                'template_body' => 'Dengan ini menerangkan bahwa {{nama}}, NIK {{nik}}, benar berdomisili di {{alamat}}. Surat ini digunakan untuk keperluan {{keperluan}}. Nomor surat: {{nomor_surat}}. Tanggal: {{tanggal}}.',
                'additional_fields' => [
                    ['key' => 'lama_tinggal', 'label' => 'Lama Tinggal', 'type' => 'text', 'required' => false],
                ],
                'required_attachments' => [
                    ['key' => 'foto_ktp', 'label' => 'Foto KTP'],
                    ['key' => 'foto_kk', 'label' => 'Foto Kartu Keluarga'],
                ],
            ],
            [
                'name' => 'Surat Pengantar untuk Pengurusan SKCK',
                'description' => 'Surat pengantar dari RT/RW untuk pengurusan Surat Keterangan Catatan Kepolisian.',
                'template_body' => 'Dengan ini kami menerangkan bahwa {{nama}}, NIK {{nik}}, beralamat di {{alamat}}, merupakan warga lingkungan RT/RW. Surat pengantar ini diberikan untuk pengurusan SKCK dengan keperluan {{keperluan}}. Nomor surat: {{nomor_surat}}. Tanggal: {{tanggal}}.',
                'additional_fields' => [
                    ['key' => 'keperluan_skck', 'label' => 'Keperluan SKCK', 'type' => 'text', 'required' => true],
                ],
                'required_attachments' => [
                    ['key' => 'foto_ktp', 'label' => 'Foto KTP'],
                    ['key' => 'foto_kk', 'label' => 'Foto Kartu Keluarga'],
                ],
                'legacy_names' => ['Surat Pengantar SKCK'],
            ],
            [
                'name' => 'Surat Keterangan Tidak Mampu (SKTM)',
                'description' => 'Menerangkan kondisi ekonomi warga untuk keperluan bantuan atau keringanan biaya.',
                'template_body' => 'Dengan ini menerangkan bahwa {{nama}}, NIK {{nik}}, beralamat di {{alamat}}, merupakan warga yang memerlukan keterangan kondisi ekonomi untuk {{keperluan}}. Nomor surat: {{nomor_surat}}. Tanggal: {{tanggal}}.',
                'additional_fields' => [
                    ['key' => 'jumlah_tanggungan', 'label' => 'Jumlah Tanggungan', 'type' => 'number', 'required' => true],
                ],
                'required_attachments' => [
                    ['key' => 'foto_ktp', 'label' => 'Foto KTP'],
                    ['key' => 'foto_kk', 'label' => 'Foto Kartu Keluarga'],
                ],
                'legacy_names' => ['Surat Keterangan Tidak Mampu'],
            ],
            [
                'name' => 'Surat Keterangan Usaha',
                'description' => 'Menerangkan bahwa warga memiliki atau menjalankan usaha di wilayah RT/RW.',
                'template_body' => 'Dengan ini menerangkan bahwa {{nama}}, NIK {{nik}}, beralamat di {{alamat}}, menjalankan usaha {{nama_usaha}}. Surat keterangan ini digunakan untuk {{keperluan}}. Nomor surat: {{nomor_surat}}. Tanggal: {{tanggal}}.',
                'additional_fields' => [
                    ['key' => 'nama_usaha', 'label' => 'Nama Usaha', 'type' => 'text', 'required' => true],
                    ['key' => 'alamat_usaha', 'label' => 'Alamat Usaha', 'type' => 'textarea', 'required' => true],
                ],
                'required_attachments' => [
                    ['key' => 'foto_ktp', 'label' => 'Foto KTP'],
                ],
            ],
            [
                'name' => 'Surat Pengantar untuk Pengurusan Pernikahan',
                'description' => 'Surat pengantar RT/RW sebagai salah satu persyaratan pengurusan administrasi pernikahan.',
                'template_body' => 'Dengan ini kami menerangkan bahwa {{nama}}, NIK {{nik}}, beralamat di {{alamat}}, mengajukan pengantar untuk pengurusan pernikahan. Keperluan: {{keperluan}}. Nomor surat: {{nomor_surat}}. Tanggal: {{tanggal}}.',
                'additional_fields' => [
                    ['key' => 'nama_pasangan', 'label' => 'Nama Calon Pasangan', 'type' => 'text', 'required' => true],
                    ['key' => 'rencana_tanggal_nikah', 'label' => 'Rencana Tanggal Pernikahan', 'type' => 'date', 'required' => false],
                ],
                'required_attachments' => [
                    ['key' => 'foto_ktp', 'label' => 'Foto KTP'],
                    ['key' => 'foto_kk', 'label' => 'Foto Kartu Keluarga'],
                ],
            ],
            [
                'name' => 'Surat Keterangan Kelahiran',
                'description' => 'Menerangkan peristiwa kelahiran anak warga di lingkungan RT/RW.',
                'template_body' => 'Dengan ini menerangkan bahwa telah lahir seorang anak dari keluarga {{nama}} yang beralamat di {{alamat}}. Surat ini digunakan untuk {{keperluan}}. Nomor surat: {{nomor_surat}}. Tanggal: {{tanggal}}.',
                'additional_fields' => [
                    ['key' => 'nama_anak', 'label' => 'Nama Anak', 'type' => 'text', 'required' => true],
                    ['key' => 'tanggal_lahir_anak', 'label' => 'Tanggal Lahir Anak', 'type' => 'date', 'required' => true],
                ],
                'required_attachments' => [
                    ['key' => 'surat_keterangan_lahir', 'label' => 'Surat Keterangan Lahir dari Fasilitas Kesehatan'],
                    ['key' => 'foto_kk', 'label' => 'Foto Kartu Keluarga'],
                ],
            ],
            [
                'name' => 'Surat Keterangan Kematian',
                'description' => 'Menerangkan peristiwa kematian warga di lingkungan RT/RW.',
                'template_body' => 'Dengan ini menerangkan bahwa {{nama_almarhum}} telah meninggal dunia pada tanggal {{tanggal_kematian}} dan berdomisili di {{alamat}}. Surat ini digunakan untuk {{keperluan}}. Nomor surat: {{nomor_surat}}. Tanggal: {{tanggal}}.',
                'additional_fields' => [
                    ['key' => 'nama_almarhum', 'label' => 'Nama Almarhum/Almarhumah', 'type' => 'text', 'required' => true],
                    ['key' => 'tanggal_kematian', 'label' => 'Tanggal Kematian', 'type' => 'date', 'required' => true],
                ],
                'required_attachments' => [
                    ['key' => 'surat_keterangan_kematian', 'label' => 'Surat Keterangan Kematian dari Fasilitas Kesehatan'],
                    ['key' => 'foto_ktp', 'label' => 'Foto KTP Almarhum/Almarhumah'],
                ],
            ],
            [
                'name' => 'Surat Keterangan Pindah/Datang',
                'description' => 'Menerangkan keperluan administrasi kepindahan atau kedatangan warga.',
                'template_body' => 'Dengan ini menerangkan bahwa {{nama}}, NIK {{nik}}, beralamat di {{alamat}}, mengajukan keterangan pindah/datang untuk {{alamat_tujuan}}. Keperluan: {{keperluan}}. Nomor surat: {{nomor_surat}}. Tanggal: {{tanggal}}.',
                'additional_fields' => [
                    ['key' => 'jenis_perpindahan', 'label' => 'Jenis Perpindahan (Pindah/Datang)', 'type' => 'text', 'required' => true],
                    ['key' => 'alamat_tujuan', 'label' => 'Alamat Tujuan', 'type' => 'textarea', 'required' => true],
                ],
                'required_attachments' => [
                    ['key' => 'foto_ktp', 'label' => 'Foto KTP'],
                    ['key' => 'foto_kk', 'label' => 'Foto Kartu Keluarga'],
                ],
            ],
        ];

        foreach ($types as $type) {
            $slug = Str::slug(str_replace('/', ' ', $type['name']));
            $legacyNames = $type['legacy_names'] ?? [];
            $existingType = LetterType::query()
                ->where('slug', $slug)
                ->first();

            if ($existingType === null && $legacyNames !== []) {
                $existingType = LetterType::query()
                    ->whereIn('name', $legacyNames)
                    ->first();
            }

            unset($type['legacy_names']);
            $type['slug'] = $slug;
            $type['is_active'] = true;

            LetterType::updateOrCreate(
                $existingType === null ? ['slug' => $slug] : ['id' => $existingType->id],
                $type,
            );
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\LetterType;
use Illuminate\Database\Seeder;

class LetterTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'name' => 'Surat Keterangan Domisili',
                'description' => 'Menerangkan bahwa warga benar tinggal di alamat tertentu di lingkungan RT/RW.',
            ],
            [
                'name' => 'Surat Keterangan Tidak Mampu',
                'description' => 'Menerangkan kondisi ekonomi warga, biasanya untuk keperluan bantuan atau keringanan biaya.',
            ],
            [
                'name' => 'Surat Pengantar KTP',
                'description' => 'Pengantar dari RT/RW untuk pembuatan atau perpanjangan KTP di kelurahan.',
            ],
            [
                'name' => 'Surat Pengantar SKCK',
                'description' => 'Pengantar dari RT/RW untuk pengurusan SKCK di kepolisian.',
            ],
        ];

        foreach ($types as $type) {
            LetterType::firstOrCreate(
                ['name' => $type['name']],
                ['description' => $type['description']]
            );
        }
    }
}

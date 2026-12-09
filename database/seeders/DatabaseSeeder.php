<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(LetterTypeSeeder::class);

        if (app()->environment('production')) {
            return;
        }

        $this->call(AdminSeeder::class);

        if (config('seeding.demo_data')) {
            $this->call(DemoDataSeeder::class);
        }
    }
}

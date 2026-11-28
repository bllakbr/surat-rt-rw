<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => 'admin@suratrt.test']);

        $admin->name = 'Pengurus RT';
        $admin->password = 'admin12345';
        $admin->role = User::ROLE_ADMIN;
        $admin->save();
    }
}
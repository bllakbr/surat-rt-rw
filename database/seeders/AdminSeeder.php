<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('seeding.admin_email');
        $password = config('seeding.admin_password');

        if (! is_string($email) || trim($email) === '' || ! is_string($password) || strlen($password) < 16) {
            throw new RuntimeException('Set SEED_ADMIN_EMAIL and a SEED_ADMIN_PASSWORD of at least 16 characters before running AdminSeeder.');
        }

        $admin = User::firstOrNew(['email' => $email]);
        $admin->name = 'Pengurus RT';
        $admin->password = $password;
        $admin->role = User::ROLE_ADMIN;
        $admin->save();
    }
}

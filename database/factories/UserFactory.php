<?php

namespace Database\Factories;

use App\Enums\UserVerificationStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => User::ROLE_WARGA,
            'nik' => fake()->numerify('320101010101####'),
            'no_hp' => '628'.fake()->numerify('##########'),
            'alamat' => fake()->address(),
            'rt' => '001',
            'rw' => '002',
            'verification_status' => UserVerificationStatus::Terverifikasi,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function pendingVerification(): static
    {
        return $this->state(fn (array $attributes) => [
            'verification_status' => UserVerificationStatus::MenungguVerifikasi,
        ]);
    }

    public function incompleteProfile(): static
    {
        return $this->state(fn (array $attributes) => [
            'nik' => null,
            'no_hp' => null,
            'alamat' => null,
            'rt' => null,
            'rw' => null,
            'verification_status' => UserVerificationStatus::BelumLengkap,
        ]);
    }
}

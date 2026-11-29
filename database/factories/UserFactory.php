<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Company;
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
     * Password yang sedang dipakai factory (di-hash sekali agar seeding cepat).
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
            'role' => UserRole::Student,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * State akun Admin Pokja PKL.
     */
    public function admin(): static
    {
        return $this->state(fn () => ['role' => UserRole::Admin]);
    }

    /**
     * State akun Guru Pembimbing.
     */
    public function teacher(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Teacher,
            'nip' => fake()->numerify('19##########0#####'),
        ]);
    }

    /**
     * State akun Mentor Industri (otomatis membuat perusahaan bila tidak diberikan).
     */
    public function mentor(?Company $company = null): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Mentor,
            'company_id' => $company?->id ?? Company::factory(),
        ]);
    }

    /**
     * State akun Siswa PKL.
     */
    public function student(): static
    {
        return $this->state(fn () => ['role' => UserRole::Student]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}

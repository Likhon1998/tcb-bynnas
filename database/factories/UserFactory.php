<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role_id' => fn () => Role::query()->where('slug', 'super-admin')->value('id'),
            'location_id' => null,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function locationManager(?int $locationId = null): static
    {
        return $this->state(fn () => [
            'role_id' => Role::query()->where('slug', 'location-manager')->value('id'),
            'location_id' => $locationId,
        ]);
    }

    public function salesOperator(?int $locationId = null): static
    {
        return $this->state(fn () => [
            'role_id' => Role::query()->where('slug', 'sales-operator')->value('id'),
            'location_id' => $locationId,
        ]);
    }

    public function dataEntry(?int $locationId = null): static
    {
        return $this->state(fn () => [
            'role_id' => Role::query()->where('slug', 'data-entry-operator')->value('id'),
            'location_id' => $locationId,
        ]);
    }
}

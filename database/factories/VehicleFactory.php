<?php

namespace Database\Factories;

use App\Models\Driver;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    protected $model = Vehicle::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'default_driver_id' => null,
            'name' => fake()->optional()->randomElement(['Truck 01', 'Pickup 01', 'Van 01']),
            'plate_number' => strtoupper(fake()->unique()->bothify('DHAKA-??-##-####')),
            'type' => fake()->randomElement(['Truck', 'Pickup', 'Van', 'Covered Van']),
            'capacity' => fake()->randomFloat(3, 500, 10000),
            'is_active' => true,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function withDefaultDriver(?Driver $driver = null): static
    {
        return $this->state(fn () => [
            'default_driver_id' => $driver?->id ?? Driver::factory(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}

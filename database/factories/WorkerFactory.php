<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\Worker;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Worker>
 */
class WorkerFactory extends Factory
{
    protected $model = Worker::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'location_id' => Location::factory(),
            'name' => fake()->name(),
            'phone' => '017'.fake()->numerify('########'),
            'address' => fake()->address(),
            'position' => fake()->randomElement(['Loader', 'Store Keeper', 'Sales Assistant', 'Distributor']),
            'daily_wage' => fake()->randomFloat(2, 400, 900),
            'joined_at' => now()->subMonths(3)->toDateString(),
            'is_active' => true,
            'notes' => null,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    protected $model = Location::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company().' Location';

        return [
            'name' => $name,
            'code' => 'LOC-'.Str::upper(Str::random(6)),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'contact_person' => fake()->name(),
            'contact_number' => fake()->numerify('01#########'),
            'is_active' => true,
            'description' => fake()->sentence(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}

<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return [
            'name'        => fake()->company(),
            'email'       => fake()->unique()->companyEmail(),
            'industry'    => fake()->randomElement([
                'Technology', 'Finance', 'Healthcare',
                'Education', 'Retail', 'Manufacturing',
            ]),
            'website'     => fake()->url(),
            'logo'        => null,
            'description' => fake()->paragraph(),
            'location'    => fake()->city() . ', ' . fake()->country(),
            'is_active'   => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}

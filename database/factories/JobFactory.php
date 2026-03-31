<?php

namespace Database\Factories;

use App\Enums\JobStatus;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Job>
 */
class JobFactory extends Factory
{
    protected $model = Job::class;

    public function definition(): array
    {
        $salaryMin = fake()->numberBetween(30_000, 80_000);

        return [
            'company_id'  => Company::factory(),
            'user_id'     => User::factory(),
            'title'       => fake()->jobTitle(),
            'description' => fake()->paragraphs(3, true),
            'location'    => fake()->city() . ', ' . fake()->country(),
            'type'        => fake()->randomElement(['full-time', 'part-time', 'contract', 'remote', 'internship']),
            'salary_min'  => $salaryMin,
            'salary_max'  => fake()->numberBetween($salaryMin + 5_000, 150_000),
            'status'      => JobStatus::OPEN,
            'expires_at'  => fake()->dateTimeBetween('+1 week', '+1 year'),
        ];
    }

    public function closed(): static
    {
        return $this->state(fn () => ['status' => JobStatus::CLOSED]);
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => JobStatus::DRAFT]);
    }

    public function expired(): static
    {
        return $this->state(fn () => ['expires_at' => now()->subDay()]);
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => ['user_id' => $user->id]);
    }

    public function forCompany(Company $company): static
    {
        return $this->state(fn () => ['company_id' => $company->id]);
    }
}

<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->create([
            'name'  => 'Admin User',
            'email' => 'admin@example.com',
        ]);

        $recruiter = User::factory()->create([
            'name'  => 'Jane Recruiter',
            'email' => 'recruiter@example.com',
        ]);

        $companies = Company::factory()->count(5)->create();

        Job::factory()
            ->count(15)
            ->forUser($admin)
            ->sequence(fn ($seq) => ['company_id' => $companies->random()->id])
            ->create();

        Job::factory()
            ->count(10)
            ->forUser($recruiter)
            ->sequence(fn ($seq) => ['company_id' => $companies->random()->id])
            ->create();

        Job::factory()
            ->count(3)
            ->closed()
            ->forUser($admin)
            ->sequence(fn ($seq) => ['company_id' => $companies->random()->id])
            ->create();

        Job::factory()
            ->count(2)
            ->expired()
            ->forUser($recruiter)
            ->sequence(fn ($seq) => ['company_id' => $companies->random()->id])
            ->create();
    }
}

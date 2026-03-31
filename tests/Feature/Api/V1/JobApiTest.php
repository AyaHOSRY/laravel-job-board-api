<?php

namespace Tests\Feature\Api\V1;

use App\Enums\JobStatus;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JobApiTest extends TestCase
{
    use RefreshDatabase;

    // ---------------------------------------------------------------
    // GET /api/v1/jobs
    // ---------------------------------------------------------------

    public function test_index_returns_paginated_open_jobs(): void
    {
        Job::factory()->count(3)->create();
        Job::factory()->closed()->count(2)->create();

        $response = $this->getJson('/api/v1/jobs');

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [['id', 'title', 'location', 'type', 'salary', 'status', 'created_at']],
                'links',
                'meta',
            ]);
    }

    public function test_index_excludes_expired_jobs(): void
    {
        Job::factory()->count(2)->create();
        Job::factory()->expired()->create();

        $this->getJson('/api/v1/jobs')->assertJsonCount(2, 'data');
    }

    public function test_index_filters_by_search_keyword(): void
    {
        Job::factory()->create(['title' => 'Senior Laravel Developer']);
        Job::factory()->create(['title' => 'React Frontend Engineer']);

        $this->getJson('/api/v1/jobs?search=Laravel')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Senior Laravel Developer');
    }

    public function test_index_filters_by_type(): void
    {
        Job::factory()->create(['type' => 'full-time']);
        Job::factory()->create(['type' => 'remote']);

        $this->getJson('/api/v1/jobs?type=remote')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'remote');
    }

    public function test_index_filters_by_salary_range(): void
    {
        Job::factory()->create(['salary_min' => 40_000, 'salary_max' => 60_000]);
        Job::factory()->create(['salary_min' => 80_000, 'salary_max' => 120_000]);

        $this->getJson('/api/v1/jobs?salary_min=70000&salary_max=130000')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.salary.min', 80_000);
    }

    public function test_index_respects_per_page_parameter(): void
    {
        Job::factory()->count(10)->create();

        $this->getJson('/api/v1/jobs?per_page=3')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.per_page', 3);
    }

    // ---------------------------------------------------------------
    // GET /api/v1/jobs/{job}
    // ---------------------------------------------------------------

    public function test_show_returns_job_with_full_detail(): void
    {
        $job = Job::factory()->create();

        $this->getJson("/api/v1/jobs/{$job->id}")
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'id', 'title', 'description', 'location',
                    'type', 'salary', 'status', 'expires_at', 'created_at',
                ],
            ])
            ->assertJsonPath('data.id', $job->id);
    }

    public function test_show_returns_404_for_missing_job(): void
    {
        $this->getJson('/api/v1/jobs/999')->assertNotFound();
    }

    public function test_show_returns_404_for_soft_deleted_job(): void
    {
        $job = Job::factory()->create();
        $job->delete();

        $this->getJson("/api/v1/jobs/{$job->id}")->assertNotFound();
    }

    // ---------------------------------------------------------------
    // POST /api/v1/jobs
    // ---------------------------------------------------------------

    public function test_store_requires_authentication(): void
    {
        $this->postJson('/api/v1/jobs', [])->assertUnauthorized();
    }

    public function test_store_creates_job_and_returns_201(): void
    {
        $user    = User::factory()->create();
        $company = Company::factory()->create();

        Sanctum::actingAs($user);

        $payload = [
            'title'       => 'Backend Engineer',
            'description' => 'Build and maintain our API.',
            'location'    => 'Cairo, Egypt',
            'type'        => 'full-time',
            'salary_min'  => 50_000,
            'salary_max'  => 80_000,
            'company_id'  => $company->id,
            'status'      => 'open',
            'expires_at'  => now()->addMonths(3)->toDateString(),
        ];

        $response = $this->postJson('/api/v1/jobs', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Backend Engineer')
            ->assertJsonPath('data.salary.min', 50_000)
            ->assertJsonPath('data.expires_at', now()->addMonths(3)->toDateString());

        $this->assertDatabaseHas('job_listings', [
            'title'   => 'Backend Engineer',
            'user_id' => $user->id,
        ]);
    }

    public function test_store_fails_validation_with_missing_fields(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/jobs', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'description', 'location', 'type', 'salary_min', 'salary_max', 'company_id']);
    }

    public function test_store_fails_validation_when_salary_max_less_than_min(): void
    {
        $user    = User::factory()->create();
        $company = Company::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/jobs', [
            'title'       => 'Dev',
            'description' => 'Desc',
            'location'    => 'Cairo',
            'type'        => 'full-time',
            'salary_min'  => 80_000,
            'salary_max'  => 50_000,
            'company_id'  => $company->id,
        ])->assertUnprocessable()->assertJsonValidationErrors(['salary_max']);
    }

    public function test_store_fails_validation_with_invalid_job_type(): void
    {
        $user    = User::factory()->create();
        $company = Company::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/jobs', [
            'title'       => 'Dev',
            'description' => 'Desc',
            'location'    => 'Cairo',
            'type'        => 'invalid-type',
            'salary_min'  => 40_000,
            'salary_max'  => 60_000,
            'company_id'  => $company->id,
        ])->assertUnprocessable()->assertJsonValidationErrors(['type']);
    }

    public function test_store_fails_when_company_does_not_exist(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/jobs', [
            'title'       => 'Dev',
            'description' => 'Desc',
            'location'    => 'Cairo',
            'type'        => 'full-time',
            'salary_min'  => 40_000,
            'salary_max'  => 60_000,
            'company_id'  => 9999,
        ])->assertUnprocessable()->assertJsonValidationErrors(['company_id']);
    }

    // ---------------------------------------------------------------
    // PATCH /api/v1/jobs/{job}
    // ---------------------------------------------------------------

    public function test_update_requires_authentication(): void
    {
        $job = Job::factory()->create();

        $this->patchJson("/api/v1/jobs/{$job->id}", ['title' => 'New'])->assertUnauthorized();
    }

    public function test_update_returns_403_for_non_owner(): void
    {
        $owner  = User::factory()->create();
        $other  = User::factory()->create();
        $job    = Job::factory()->forUser($owner)->create();

        Sanctum::actingAs($other);

        $this->patchJson("/api/v1/jobs/{$job->id}", ['title' => 'Hacked'])
            ->assertForbidden();
    }

    public function test_update_succeeds_for_owner(): void
    {
        $user = User::factory()->create();
        $job  = Job::factory()->forUser($user)->create();

        Sanctum::actingAs($user);

        $this->patchJson("/api/v1/jobs/{$job->id}", ['title' => 'Updated Title'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated Title');

        $this->assertDatabaseHas('job_listings', [
            'id'    => $job->id,
            'title' => 'Updated Title',
        ]);
    }

    public function test_update_persists_expires_at(): void
    {
        $user      = User::factory()->create();
        $job       = Job::factory()->forUser($user)->create();
        $expiresAt = now()->addMonths(6)->toDateString();

        Sanctum::actingAs($user);

        $this->patchJson("/api/v1/jobs/{$job->id}", ['expires_at' => $expiresAt])
            ->assertOk()
            ->assertJsonPath('data.expires_at', $expiresAt);
    }

    public function test_update_fails_validation_with_invalid_status(): void
    {
        $user = User::factory()->create();
        $job  = Job::factory()->forUser($user)->create();

        Sanctum::actingAs($user);

        $this->patchJson("/api/v1/jobs/{$job->id}", ['status' => 'nonexistent'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    // ---------------------------------------------------------------
    // DELETE /api/v1/jobs/{job}
    // ---------------------------------------------------------------

    public function test_destroy_requires_authentication(): void
    {
        $job = Job::factory()->create();

        $this->deleteJson("/api/v1/jobs/{$job->id}")->assertUnauthorized();
    }

    public function test_destroy_returns_403_for_non_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $job   = Job::factory()->forUser($owner)->create();

        Sanctum::actingAs($other);

        $this->deleteJson("/api/v1/jobs/{$job->id}")->assertForbidden();
    }

    public function test_destroy_soft_deletes_job_for_owner(): void
    {
        $user = User::factory()->create();
        $job  = Job::factory()->forUser($user)->create();

        Sanctum::actingAs($user);

        $this->deleteJson("/api/v1/jobs/{$job->id}")->assertNoContent();

        $this->assertSoftDeleted('job_listings', ['id' => $job->id]);
    }

    public function test_destroy_returns_404_for_already_deleted_job(): void
    {
        $user = User::factory()->create();
        $job  = Job::factory()->forUser($user)->create();
        $job->delete();

        Sanctum::actingAs($user);

        $this->deleteJson("/api/v1/jobs/{$job->id}")->assertNotFound();
    }
}

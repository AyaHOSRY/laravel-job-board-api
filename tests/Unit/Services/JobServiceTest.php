<?php

namespace Tests\Unit\Services;

use App\DTOs\JobDTO;
use App\Models\Job;
use App\Repositories\Contracts\JobRepositoryInterface;
use App\Services\JobService;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class JobServiceTest extends TestCase
{
    private JobRepositoryInterface&MockInterface $repo;
    private JobService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repo    = Mockery::mock(JobRepositoryInterface::class);
        $this->service = new JobService($this->repo);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    // ---------------------------------------------------------------
    // listJobs
    // ---------------------------------------------------------------

    public function test_list_jobs_delegates_to_repository_with_filters_and_per_page(): void
    {
        $filters   = ['search' => 'laravel', 'type' => 'full-time'];
        $perPage   = 10;
        $paginator = $this->makePaginator();

        $this->repo
            ->shouldReceive('cachedPaginate')
            ->once()
            ->with($filters, $perPage)
            ->andReturn($paginator);

        $result = $this->service->listJobs($filters, $perPage);

        $this->assertSame($paginator, $result);
    }

    public function test_list_jobs_uses_default_per_page_of_15(): void
    {
        $paginator = $this->makePaginator();

        $this->repo
            ->shouldReceive('cachedPaginate')
            ->once()
            ->with([], 15)
            ->andReturn($paginator);

        $result = $this->service->listJobs([]);

        $this->assertSame($paginator, $result);
    }

    // ---------------------------------------------------------------
    // showJob
    // ---------------------------------------------------------------

    public function test_show_job_delegates_to_find_or_fail(): void
    {
        $job = new Job(['id' => 42]);

        $this->repo
            ->shouldReceive('findOrFail')
            ->once()
            ->with(42)
            ->andReturn($job);

        $result = $this->service->showJob(42);

        $this->assertSame($job, $result);
    }

    // ---------------------------------------------------------------
    // createJob
    // ---------------------------------------------------------------

    public function test_create_job_builds_dto_and_delegates_to_repository(): void
    {
        $userId  = 7;
        $data    = $this->validJobData();
        $created = new Job();

        $this->repo
            ->shouldReceive('create')
            ->once()
            ->withArgs(function (JobDTO $dto, int $id) use ($userId, $data) {
                return $dto->title     === $data['title']
                    && $dto->salaryMin === (float) $data['salary_min']
                    && $dto->expiresAt === $data['expires_at']
                    && $id             === $userId;
            })
            ->andReturn($created);

        $result = $this->service->createJob($data, $userId);

        $this->assertSame($created, $result);
    }

    // ---------------------------------------------------------------
    // updateJob
    // ---------------------------------------------------------------

    public function test_update_job_merges_existing_attributes_and_new_data(): void
    {
        $job = new Job();
        $job->forceFill([
            'title'       => 'Old Title',
            'description' => 'Old Description',
            'location'    => 'Old Location',
            'type'        => 'full-time',
            'salary_min'  => 40_000,
            'salary_max'  => 60_000,
            'company_id'  => 1,
            'status'      => \App\Enums\JobStatus::OPEN,
            'expires_at'  => null,
        ]);

        $updated = new Job();

        $this->repo
            ->shouldReceive('update')
            ->once()
            ->withArgs(function (Job $j, JobDTO $dto) use ($job) {
                return $j === $job && $dto->title === 'New Title';
            })
            ->andReturn($updated);

        $result = $this->service->updateJob($job, ['title' => 'New Title']);

        $this->assertSame($updated, $result);
    }

    // ---------------------------------------------------------------
    // deleteJob
    // ---------------------------------------------------------------

    public function test_delete_job_delegates_to_repository(): void
    {
        $job = new Job();

        $this->repo
            ->shouldReceive('delete')
            ->once()
            ->with($job);

        $this->service->deleteJob($job);

        $this->addToAssertionCount(1);
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    private function makePaginator(): LengthAwarePaginator
    {
        return new LengthAwarePaginator([], 0, 15);
    }

    private function validJobData(): array
    {
        return [
            'title'       => 'Senior Engineer',
            'description' => 'Write great code.',
            'location'    => 'Cairo, Egypt',
            'type'        => 'full-time',
            'salary_min'  => 50_000,
            'salary_max'  => 90_000,
            'company_id'  => 1,
            'status'      => 'open',
            'expires_at'  => now()->addMonths(3)->toDateString(),
        ];
    }
}

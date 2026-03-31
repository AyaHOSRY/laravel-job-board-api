<?php

namespace App\Services;

use App\DTOs\JobDTO;
use App\Models\Job;
use App\Repositories\Contracts\JobRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class JobService
{
    public function __construct(
        private readonly JobRepositoryInterface $jobs,
    ) {}

    public function listJobs(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->jobs->cachedPaginate($filters, $perPage);
    }

    public function showJob(int $id): Job
    {
        return $this->jobs->findOrFail($id);
    }

    public function createJob(array $data, int $userId): Job
    {
        $dto = JobDTO::fromRequest($data);

        return $this->jobs->create($dto, $userId);
    }

    public function updateJob(Job $job, array $data): Job
    {
        $dto = JobDTO::fromRequest(array_merge($job->toArray(), $data));

        return $this->jobs->update($job, $dto);
    }

    public function deleteJob(Job $job): void
    {
        $this->jobs->delete($job);
    }
}

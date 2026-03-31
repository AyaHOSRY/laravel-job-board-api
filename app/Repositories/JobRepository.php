<?php

namespace App\Repositories;

use App\DTOs\JobDTO;
use App\Models\Job;
use App\Repositories\Contracts\JobRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class JobRepository implements JobRepositoryInterface
{
    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return Job::query()
            ->open()
            ->notExpired()
            ->search($filters['search'] ?? null)
            ->when(isset($filters['type']), fn ($q) => $q->byType($filters['type']))
            ->salaryRange($filters['salary_min'] ?? null, $filters['salary_max'] ?? null)
            ->with('company:id,name,logo,location')
            ->withCount('applications')
            ->latest()
            ->paginate($perPage);
    }

    public function cachedPaginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $key = 'jobs:list:' . md5(serialize($filters) . $perPage);

        return Cache::tags(['jobs'])->remember(
            $key,
            now()->addMinutes(10),
            fn () => $this->paginate($filters, $perPage)
        );
    }

    public function findOrFail(int $id): Job
    {
        return Job::with(['company:id,name,logo,location', 'user:id,name'])->findOrFail($id);
    }

    public function create(JobDTO $dto, int $userId): Job
    {
        $job = Job::create(array_merge($dto->toArray(), ['user_id' => $userId]));
        $this->flushCache();

        return $job->load('company:id,name,logo,location');
    }

    public function update(Job $job, JobDTO $dto): Job
    {
        $job->update($dto->toArray());
        $this->flushCache();

        return $job->fresh('company:id,name,logo,location');
    }

    public function delete(Job $job): void
    {
        $job->delete();
        $this->flushCache();
    }

    private function flushCache(): void
    {
        Cache::tags(['jobs'])->flush();
    }
}

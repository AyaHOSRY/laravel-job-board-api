<?php

namespace App\Repositories\Contracts;

use App\DTOs\JobDTO;
use App\Models\Job;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface JobRepositoryInterface
{
    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator;

    public function cachedPaginate(array $filters, int $perPage = 15): LengthAwarePaginator;

    public function findOrFail(int $id): Job;

    public function create(JobDTO $dto, int $userId): Job;

    public function update(Job $job, JobDTO $dto): Job;

    public function delete(Job $job): void;
}

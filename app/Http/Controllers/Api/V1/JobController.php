<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseJobController;
use App\Http\Requests\StoreJobRequest;
use App\Http\Requests\UpdateJobRequest;
use App\Http\Resources\V1\JobResource;
use App\Models\Job;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class JobController extends BaseJobController
{

    public function index(Request $request): AnonymousResourceCollection
    {
        $jobs = $this->service->listJobs(
            $request->only(['search', 'type', 'salary_min', 'salary_max']),
            (int) $request->input('per_page', 15),
        );

        return JobResource::collection($jobs);
    }

    public function show(Job $job): JobResource
    {
        return new JobResource($this->service->showJob($job->id));
    }

    public function store(StoreJobRequest $request): JsonResponse
    {
        $job = $this->service->createJob($request->validated(), $request->user()->id);

        return (new JobResource($job))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateJobRequest $request, Job $job): JobResource
    {
        return new JobResource($this->service->updateJob($job, $request->validated()));
    }

    public function destroy(Job $job): JsonResponse
    {
        $this->authorize('delete', $job);

        $this->service->deleteJob($job);

        return $this->noContent();
    }
}

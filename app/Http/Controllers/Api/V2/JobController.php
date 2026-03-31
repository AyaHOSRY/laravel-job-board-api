<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Api\BaseJobController;
use App\Http\Resources\V2\JobResource;
use App\Models\Job;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * V2 reads from the same service/cache layer but wraps responses in the V2
 * resource transformer (formatted salary, applicants_count, status_label).
 */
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
}

<?php

namespace App\Policies;

use App\Models\Job;
use App\Models\User;

class JobPolicy
{
    /**
     * Any authenticated user may post a job listing.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Only the owner (or an admin) may update a listing.
     */
    public function update(User $user, Job $job): bool
    {
        return $user->id === $job->user_id || $user->hasRole('admin');
    }

    /**
     * Only the owner (or an admin) may delete a listing.
     */
    public function delete(User $user, Job $job): bool
    {
        return $user->id === $job->user_id || $user->hasRole('admin');
    }
}

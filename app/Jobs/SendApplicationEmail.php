<?php

namespace App\Jobs;

use App\Models\JobApplication;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendApplicationEmail implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    /**
     * Retry up to 3 times before marking the job as failed.
     */
    public int $tries = 3;

    /**
     * Exponential back-off: retry after 30 s, 60 s, 120 s.
     */
    public function backoff(): array
    {
        return [30, 60, 120];
    }

    /**
     * Delete the job if the related application no longer exists
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(
        private readonly JobApplication $application,
    ) {}

    public function handle(): void
    {
        $application = $this->application->load(['job.company', 'user']);

        Mail::to($application->user->email)
            ->send(new \App\Mail\ApplicationConfirmation($application));

        if ($application->job->company?->email) {
            Mail::to($application->job->company->email)
                ->send(new \App\Mail\NewApplicationAlert($application));
        }

        Log::info('Application emails dispatched', [
            'application_id' => $application->id,
            'applicant'      => $application->user->email,
        ]);
    }

    
    public function failed(\Throwable $e): void
    {
        Log::error('SendApplicationEmail failed permanently', [
            'application_id' => $this->application->id,
            'error'          => $e->getMessage(),
        ]);
    }
}

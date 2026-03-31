@component('mail::message')
# New Application Received

A new application has been submitted for **{{ $application->job->title }}**.

@component('mail::table')
| Field | Details |
|:------|:--------|
| Applicant | {{ $application->user->name }} |
| Email | {{ $application->user->email }} |
| Position | {{ $application->job->title }} |
| Applied at | {{ $application->created_at->toFormattedDateString() }} |
@endcomponent

@component('mail::button', ['url' => config('app.url')])
Review Application
@endcomponent

Thanks,
{{ config('app.name') }}
@endcomponent

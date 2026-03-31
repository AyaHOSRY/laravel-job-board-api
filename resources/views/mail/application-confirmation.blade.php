@component('mail::message')
# Application Received

Hi {{ $application->user->name }},

Thank you for applying to **{{ $application->job->title }}**
at **{{ $application->job->company->name }}**.

We have received your application and will review it shortly.
You can expect to hear back from us within 5–7 business days.

@component('mail::panel')
**Position:** {{ $application->job->title }}
**Company:** {{ $application->job->company->name }}
**Location:** {{ $application->job->location }}
@endcomponent

Thanks,
{{ config('app.name') }}
@endcomponent

<?php

namespace App\Http\Requests;

use App\Enums\JobStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        $job = $this->route('job');

        return $job && $this->user()?->can('update', $job);
    }

    public function rules(): array
    {
        return [
            'title'       => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'string'],
            'location'    => ['sometimes', 'string', 'max:255'],
            'type'        => ['sometimes', 'string', Rule::in(['full-time', 'part-time', 'contract', 'remote', 'internship'])],
            'salary_min'  => ['sometimes', 'numeric', 'min:0'],
            'salary_max'  => ['sometimes', 'numeric', 'gte:salary_min'],
            'company_id'  => ['sometimes', 'integer', 'exists:companies,id'],
            'status'      => ['sometimes', Rule::enum(JobStatus::class)],
            'expires_at'  => ['nullable', 'date', 'after:today'],
        ];
    }
}

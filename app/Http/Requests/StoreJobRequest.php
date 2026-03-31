<?php

namespace App\Http\Requests;

use App\Enums\JobStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'location'    => ['required', 'string', 'max:255'],
            'type'        => ['required', 'string', Rule::in(['full-time', 'part-time', 'contract', 'remote', 'internship'])],
            'salary_min'  => ['required', 'numeric', 'min:0'],
            'salary_max'  => ['required', 'numeric', 'gte:salary_min'],
            'company_id'  => ['required', 'integer', 'exists:companies,id'],
            'status'      => ['sometimes', Rule::enum(JobStatus::class)],
            'expires_at'  => ['nullable', 'date', 'after:today'],
        ];
    }
}

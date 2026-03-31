<?php

namespace App\DTOs;

class JobDTO
{
    public function __construct(
        public readonly string  $title,
        public readonly string  $description,
        public readonly string  $location,
        public readonly string  $type,
        public readonly float   $salaryMin,
        public readonly float   $salaryMax,
        public readonly int     $companyId,
        public readonly ?string $status = 'open',
        public readonly ?string $expiresAt = null,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            title:       $data['title'],
            description: $data['description'],
            location:    $data['location'],
            type:        $data['type'],
            salaryMin:   (float) $data['salary_min'],
            salaryMax:   (float) $data['salary_max'],
            companyId:   (int) $data['company_id'],
            status:      isset($data['status'])
                             ? (is_string($data['status']) ? $data['status'] : $data['status']->value)
                             : 'open',
            expiresAt:   $data['expires_at'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'title'       => $this->title,
            'description' => $this->description,
            'location'    => $this->location,
            'type'        => $this->type,
            'salary_min'  => $this->salaryMin,
            'salary_max'  => $this->salaryMax,
            'company_id'  => $this->companyId,
            'status'      => $this->status,
            'expires_at'  => $this->expiresAt,
        ];
    }
}
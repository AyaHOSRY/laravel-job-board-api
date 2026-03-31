<?php

namespace App\Http\Resources\V2;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;


class JobResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'title'            => $this->title,
            'location'         => $this->location,
            'type'             => $this->type,
            'salary_range'     => $this->formatSalary(),
            'status'           => $this->status->value,
            'status_label'     => $this->status->label(),
            'expires_at'       => $this->expires_at?->toDateString(),
            'applicants_count' => $this->whenCounted('applications'),
            'company'          => $this->whenLoaded('company', fn () => [
                'id'       => $this->company->id,
                'name'     => $this->company->name,
                'logo'     => $this->company->logo,
            ]),
            'meta' => [
                'is_active'  => $this->status->isActive(),
                'created_at' => $this->created_at->toDateTimeString(),
            ],
        ];
    }

    private function formatSalary(): string
    {
        $fmt = fn (float $n) => '$' . number_format($n / 1000, 0) . 'k';

        return $fmt($this->salary_min) . ' – ' . $fmt($this->salary_max);
    }
}

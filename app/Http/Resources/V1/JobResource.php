<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'description' => $this->description,
            'location'    => $this->location,
            'type'        => $this->type,
            'salary'      => [
                'min' => $this->salary_min,
                'max' => $this->salary_max,
            ],
            'status'      => $this->status->value,
            'expires_at'  => $this->expires_at?->toDateString(),
            'company'     => $this->whenLoaded('company', fn () => [
                'id'       => $this->company->id,
                'name'     => $this->company->name,
                'logo'     => $this->company->logo,
                'location' => $this->company->location,
            ]),
            'posted_by'   => $this->whenLoaded('user', fn () => [
                'id'   => $this->user->id,
                'name' => $this->user->name,
            ]),
            'created_at'  => $this->created_at->toDateTimeString(),
        ];
    }
}

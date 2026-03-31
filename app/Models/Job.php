<?php

namespace App\Models;

use App\Enums\JobStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Job extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'job_listings'; 

    protected $fillable = [
        'company_id', 'user_id', 'title',
        'description', 'location', 'type',
        'salary_min', 'salary_max',
        'status', 'expires_at',
    ];

    protected $casts = [
        'salary_min'  => 'float',
        'salary_max'  => 'float',
        'expires_at'  => 'datetime',
        'status'      => JobStatus::class,
    ];

    // Relationships
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    // Scopes — shows Eloquent depth
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', JobStatus::OPEN);
    }

    public function scopeNotExpired(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>=', now());
        });
    }

    public function scopeByType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeSalaryRange(Builder $query, ?float $min, ?float $max): Builder
    {
        return $query
            ->when($min, fn($q) => $q->where('salary_min', '>=', $min))
            ->when($max, fn($q) => $q->where('salary_max', '<=', $max));
    }

    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        return $query->when($keyword, fn($q) =>
            $q->where(fn($q) =>
                $q->where('title', 'like', "%{$keyword}%")
                  ->orWhere('description', 'like', "%{$keyword}%")
                  ->orWhere('location', 'like', "%{$keyword}%")
            )
        );
    }
}
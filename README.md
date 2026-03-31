# Laravel Job Board API

> Skill showcase — small scope, deep implementation.

A production-quality REST API for job listings built with **Laravel 12**, designed around five senior-engineer concepts: clean layered architecture, advanced Eloquent, API versioning, queued background jobs, and Redis caching.

---

## Table of Contents

- [Tech Stack](#tech-stack)
- [Architecture Overview](#architecture-overview)
- [Project Structure](#project-structure)
- [Setup](#setup)
- [Environment Variables](#environment-variables)
- [API Reference](#api-reference)
- [Key Design Decisions](#key-design-decisions)
- [Running the Queue Worker](#running-the-queue-worker)

---

## Tech Stack

| Layer | Technology |
|---|---|
| Framework | Laravel 12 (PHP 8.2+) |
| Authentication | Laravel Sanctum (token-based) |
| Database | MySQL via XAMPP |
| Cache / Queue | Redis (`predis/predis`) |
| Permissions | `spatie/laravel-permission` |
| Testing | PHPUnit 11 |

---

## Architecture Overview

```
HTTP Request
    │
    ▼
┌─────────────────────────────────┐
│  routes/api.php  (v1 / v2)      │  URI-based versioning, throttle:api
└────────────┬────────────────────┘
             │
             ▼
┌─────────────────────────────────┐
│  FormRequest  (validation)      │  StoreJobRequest / UpdateJobRequest
└────────────┬────────────────────┘
             │
             ▼
┌─────────────────────────────────┐
│  JobController  (thin)          │  delegates immediately, no business logic
└────────────┬────────────────────┘
             │
             ▼
┌─────────────────────────────────┐
│  JobService  (orchestration)    │  business rules, DTO construction
└────────────┬────────────────────┘
             │
             ▼
┌─────────────────────────────────┐
│  JobRepository  (data access)   │  Eloquent + Redis cache
└────────────┬────────────────────┘
             │
             ▼
┌─────────────────────────────────┐
│  Job (Eloquent Model)           │  scopes, casts, relationships
└─────────────────────────────────┘
             │
             ▼
┌─────────────────────────────────┐
│  JobResource V1 / V2            │  versioned JSON transformers
└─────────────────────────────────┘
```

---

## Project Structure

```
app/
├── DTOs/
│   └── JobDTO.php                  # Typed data-transfer object
├── Enums/
│   └── JobStatus.php               # open | closed | draft
├── Http/
│   ├── Controllers/
│   │   ├── Controller.php          # Base: success() / error() helpers
│   │   └── Api/
│   │       ├── V1/JobController.php
│   │       └── V2/JobController.php
│   ├── Requests/
│   │   ├── StoreJobRequest.php
│   │   └── UpdateJobRequest.php
│   └── Resources/
│       ├── V1/JobResource.php      # Full detail shape
│       └── V2/JobResource.php      # salary_range, status_label, applicants_count
├── Jobs/
│   └── SendApplicationEmail.php    # Queued, 3 retries, exponential back-off
├── Models/
│   ├── Job.php                     # Scopes: open, notExpired, byType, salaryRange, search
│   ├── Company.php
│   ├── JobApplication.php
│   └── User.php
├── Repositories/
│   ├── Contracts/
│   │   └── JobRepositoryInterface.php
│   └── JobRepository.php           # Cache::tags(['jobs'])->remember()
├── Services/
│   └── JobService.php
└── Providers/
    └── AppServiceProvider.php      # binds interface → implementation
routes/
└── api.php                         # v1 (CRUD) + v2 (read-only enriched)
```

---

## Setup

```bash
# 1. Clone and install dependencies
git clone <repo-url> laravel-job-board-api
cd laravel-job-board-api
composer install

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Configure .env — set DB_* and CACHE_STORE=redis (see below)

# 4. Run migrations
php artisan migrate

# 5. Start the development server
php artisan serve
```

---

## Environment Variables

```dotenv
# Database (XAMPP MySQL defaults)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=job_board
DB_USERNAME=root
DB_PASSWORD=

# Redis — required for tagged cache + queue
REDIS_HOST=127.0.0.1
REDIS_PORT=6379

# Cache — must be redis for Cache::tags() to work
CACHE_STORE=redis

# Queue — must be redis (or database) for async job processing
QUEUE_CONNECTION=redis

# Mail (for SendApplicationEmail job)
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="noreply@jobboard.test"
```

---

## API Reference

All endpoints are prefixed with `/api`.

### Authentication

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| `GET` | `/api/user` | Bearer token | Current authenticated user |

### Jobs — v1

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| `GET` | `/api/v1/jobs` | Public | Paginated list (cached 10 min) |
| `GET` | `/api/v1/jobs/{id}` | Public | Single job detail |
| `POST` | `/api/v1/jobs` | Required | Create a job listing |
| `PATCH` | `/api/v1/jobs/{id}` | Required | Update a job listing |
| `DELETE` | `/api/v1/jobs/{id}` | Required | Soft-delete a job listing |

#### Query Parameters (GET `/api/v1/jobs`)

| Param | Type | Description |
|-------|------|-------------|
| `search` | string | Fulltext on title, description, location |
| `type` | string | `full-time` \| `part-time` \| `contract` \| `remote` \| `internship` |
| `salary_min` | number | Minimum salary filter |
| `salary_max` | number | Maximum salary filter |
| `per_page` | integer | Results per page (default: 15) |

#### Store / Update Payload

```json
{
  "title": "Senior PHP Engineer",
  "description": "We are looking for...",
  "location": "Remote",
  "type": "full-time",
  "salary_min": 80000,
  "salary_max": 120000,
  "company_id": 1,
  "status": "open",
  "expires_at": "2026-12-31"
}
```

#### v1 Response Shape

```json
{
  "data": {
    "id": 1,
    "title": "Senior PHP Engineer",
    "description": "...",
    "location": "Remote",
    "type": "full-time",
    "salary": { "min": 80000, "max": 120000 },
    "status": "open",
    "expires_at": "2026-12-31",
    "company": { "id": 1, "name": "Acme Corp", "logo": null, "location": "NY" },
    "created_at": "2026-03-31 12:00:00"
  }
}
```

### Jobs — v2

Read-only. Same filters, enriched response.

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| `GET` | `/api/v2/jobs` | Public | Enriched paginated list |
| `GET` | `/api/v2/jobs/{id}` | Public | Enriched single job |

#### v2 Response Shape

```json
{
  "data": {
    "id": 1,
    "title": "Senior PHP Engineer",
    "location": "Remote",
    "type": "full-time",
    "salary_range": "$80k – $120k",
    "status": "open",
    "status_label": "Open",
    "expires_at": "2026-12-31",
    "applicants_count": 14,
    "company": { "id": 1, "name": "Acme Corp", "logo": null },
    "meta": {
      "is_active": true,
      "created_at": "2026-03-31 12:00:00"
    }
  }
}
```

---

## Key Design Decisions

### 1. Interface-bound Repository

`JobRepositoryInterface` is bound in `AppServiceProvider`. This means `JobService` depends on an abstraction — you can swap `JobRepository` for a fake/stub in tests without touching service code:

```php
// In a test:
$this->app->bind(JobRepositoryInterface::class, FakeJobRepository::class);
```

### 2. Cache::tags(['jobs'])->remember()

All job list reads go through `cachedPaginate()`, which wraps the query in a tagged Redis cache bucket. On any write (create / update / delete), `Cache::tags(['jobs'])->flush()` invalidates the entire group atomically — no stale pages survive.

```php
Cache::tags(['jobs'])->remember($key, now()->addMinutes(10), fn () => $this->paginate($filters));
```

> Requires `CACHE_STORE=redis` — file/database drivers do not support tags.

### 3. Versioned Transformers

`V1\JobResource` and `V2\JobResource` are completely independent classes. V2 introduces `salary_range` (formatted string), `status_label`, and `applicants_count` without modifying the V1 contract. Clients on v1 are never broken.

### 4. Queue Job with Retry Logic

`SendApplicationEmail` implements `ShouldQueue` with:
- `$tries = 3` — retry limit
- `backoff(): [30, 60, 120]` — exponential back-off in seconds
- `$deleteWhenMissingModels = true` — prevents phantom retries on deleted records
- `failed()` — logs permanently-failed jobs for alerting

### 5. Eloquent Scopes

Five named scopes on `Job` keep query intent declarative:

```php
Job::query()->open()->notExpired()->search($q)->byType('remote')->salaryRange(50000, 120000)->paginate();
```

---

## Running the Queue Worker

```bash
# Development (restarts on failure, 1 retry)
php artisan queue:listen --tries=1

# Production
php artisan queue:work redis --tries=3 --sleep=3 --timeout=60

# View failed jobs
php artisan queue:failed

# Retry a specific failed job
php artisan queue:retry <id>
```

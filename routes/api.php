<?php

use App\Http\Controllers\Api\V1\JobController as V1JobController;
use App\Http\Controllers\Api\V2\JobController as V2JobController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| All routes are prefixed with /api automatically by bootstrap/app.php.
|
| Versioning strategy: URI-based (/api/v1, /api/v2).
| Rate limiting: 60 requests / minute per IP (throttle:api).
|
*/

// -----------------------------------------------------------------
// API v1
// -----------------------------------------------------------------
Route::prefix('v1')->middleware('throttle:api')->group(function () {

    // Public — no auth required
    Route::get('/jobs', [V1JobController::class, 'index']);
    Route::get('/jobs/{job}', [V1JobController::class, 'show']);

    // Protected — requires a valid Sanctum token
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/jobs', [V1JobController::class, 'store']);
        Route::patch('/jobs/{job}', [V1JobController::class, 'update']);
        Route::delete('/jobs/{job}', [V1JobController::class, 'destroy']);

        Route::get('/user', fn (Request $request) => $request->user());
    });
});

// -----------------------------------------------------------------
// API v2  — read-only; enriched transformer (salary_range, status_label,
//            applicants_count). Write endpoints remain on v1.
// -----------------------------------------------------------------
Route::prefix('v2')->middleware('throttle:api')->group(function () {
    Route::get('/jobs', [V2JobController::class, 'index']);
    Route::get('/jobs/{job}', [V2JobController::class, 'show']);
});

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\JobService;

abstract class BaseJobController extends Controller
{
    public function __construct(protected readonly JobService $service) {}
}

<?php

declare(strict_types=1);

use App\Modules\Core\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)
    ->middleware('throttle:60,1')
    ->name('health');

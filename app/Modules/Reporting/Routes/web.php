<?php

declare(strict_types=1);

use App\Modules\Reporting\Http\Controllers\DemoDashboardController;
use App\Modules\Reporting\Http\Middleware\EnsureDemoModeEnabled;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', DemoDashboardController::class)
    ->middleware(EnsureDemoModeEnabled::class)
    ->name('dashboard');

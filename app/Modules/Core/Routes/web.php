<?php

declare(strict_types=1);

use App\Modules\Core\Http\Controllers\HomeController;
use App\Modules\Core\Http\Controllers\RoadmapController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/feuille-de-route', RoadmapController::class)->name('roadmap');

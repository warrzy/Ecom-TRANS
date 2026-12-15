<?php

declare(strict_types=1);

use App\Modules\Core\Http\Controllers\HomeController;
use App\Modules\Core\Http\Controllers\OfflinePageController;
use App\Modules\Core\Http\Controllers\RoadmapController;
use App\Modules\Core\Http\Controllers\ServiceWorkerController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/feuille-de-route', RoadmapController::class)->name('roadmap');

// PWA (LOOP 02) : service worker versionné et page hors ligne autonome.
Route::get('/sw.js', ServiceWorkerController::class)->name('pwa.service-worker');
Route::get('/hors-ligne', OfflinePageController::class)->name('pwa.offline');

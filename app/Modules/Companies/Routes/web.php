<?php

declare(strict_types=1);

use App\Modules\Companies\Http\Controllers;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'two-factor.enrolled'])->group(function (): void {
    Route::get('/compagnies', Controllers\CompanyIndex::class)->name('companies.index');
    Route::post('/compagnies/{company:uuid}/activer', Controllers\SwitchCompany::class)->middleware('throttle:30,1')->name('companies.switch');
});

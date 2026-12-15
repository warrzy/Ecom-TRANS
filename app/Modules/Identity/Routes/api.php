<?php

declare(strict_types=1);

use App\Modules\Identity\Http\Controllers\Api;
use Illuminate\Support\Facades\Route;

/*
| API v1 — authentification et compte (préfixe /api/v1, noms api.v1.*).
| Contrat : docs/api/openapi.yaml · format : docs/API_STRATEGY.md
*/
Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('/token', Api\IssueToken::class)->middleware('throttle:auth')->name('token');
    Route::post('/two-factor', Api\CompleteTwoFactor::class)->middleware('throttle:auth')->name('two-factor');
    Route::post('/register', Api\Register::class)->middleware('throttle:registration')->name('register');
    Route::post('/password/forgot', Api\ForgotPassword::class)->middleware('throttle:password-reset')->name('password.forgot');
    Route::post('/logout', Api\RevokeToken::class)->middleware(['auth:sanctum'])->name('logout');
});

Route::middleware(['auth:sanctum', 'account.active', 'throttle:api'])->group(function (): void {
    Route::get('/me', Api\ShowMe::class)->name('me');
    Route::patch('/me', Api\UpdateMe::class)->name('me.update');
    Route::get('/me/devices', Api\ListDevices::class)->name('me.devices');
    Route::delete('/me/devices/{device}', Api\RevokeDevice::class)->whereNumber('device')->name('me.devices.destroy');
    Route::get('/me/sessions', Api\ListSessions::class)->name('me.sessions');
});

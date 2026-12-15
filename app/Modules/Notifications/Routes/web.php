<?php

declare(strict_types=1);

use App\Modules\Notifications\Http\Controllers;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'two-factor.enrolled', 'platform', 'can:platform.mail.administer'])->prefix('super-admin/e-mails')->name('platform.mail.')->group(function (): void {
    Route::get('/', Controllers\MailSettingsPage::class)->name('index');
    Route::put('/', Controllers\UpdateMailSettings::class)->name('update');
    Route::post('/test', Controllers\SendTestMail::class)->middleware('throttle:5,1')->name('test');
});

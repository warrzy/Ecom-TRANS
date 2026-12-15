<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Auth;

use App\Modules\Identity\Contracts\OtpChannel;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\PhoneNumbers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class VerifyPhonePage
{
    public function __invoke(Request $request, PhoneNumbers $phones, OtpChannel $sms): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->phone === null || $user->phone_verified_at !== null) {
            return redirect()->route('account.profile');
        }

        return Inertia::render('auth/VerifyPhone', [
            'phone' => $phones->mask($user->phone),
            'smsAvailable' => $sms->isAvailable(),
            'status' => $request->session()->get('status'),
        ]);
    }
}

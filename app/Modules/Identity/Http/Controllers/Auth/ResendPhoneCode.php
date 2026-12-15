<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Auth;

use App\Modules\Identity\Actions\Profile\SendPhoneVerificationCode;
use App\Modules\Identity\Exceptions\OtpDeliveryUnavailable;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ResendPhoneCode
{
    public function __invoke(Request $request, SendPhoneVerificationCode $send): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $send->handle($user);
        } catch (OtpDeliveryUnavailable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Un nouveau code vient d\'être envoyé.');
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Account;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\TwoFactorAuthenticator;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Le secret TOTP n'est exposé que pendant l'activation (non confirmée) ; il disparaît ensuite. */
final class SecurityPage
{
    public function __invoke(Request $request, TwoFactorAuthenticator $twoFactor): Response
    {
        /** @var User $user */
        $user = $request->user();
        $pending = $user->two_factor_secret !== null && $user->two_factor_confirmed_at === null;

        return Inertia::render('account/Security', [
            'twoFactor' => [
                'enabled' => $user->hasTwoFactorEnabled(),
                'pending' => $pending,
                'required' => $user->requiresTwoFactor(),
                'qr_image' => $pending ? 'data:image/svg+xml;base64,'.base64_encode($twoFactor->qrCodeSvg($user, (string) $user->two_factor_secret)) : null,
                'secret' => $pending ? $user->two_factor_secret : null,
                'recovery_codes_remaining' => count($user->two_factor_recovery_codes ?? []),
                'confirmed_at' => $user->two_factor_confirmed_at?->toIso8601String(),
            ],
            'recoveryCodes' => $request->session()->get('recoveryCodes'),
            'warning' => $request->session()->get('warning'),
            'passwordConfirmed' => time() - (int) $request->session()->get('auth.password_confirmed_at', 0) < (int) config('auth.password_timeout', 10800),
        ]);
    }
}

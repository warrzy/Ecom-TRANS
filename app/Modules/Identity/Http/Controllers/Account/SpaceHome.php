<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Account;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\PhoneNumbers;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Accueil de l'espace privé : état réel du compte et de ses rattachements. */
final class SpaceHome
{
    public function __invoke(Request $request, PhoneNumbers $phones): Response
    {
        /** @var User $user */
        $user = $request->user();
        $user->load('memberships.company');

        return Inertia::render('space/Index', [
            'account' => [
                'type' => $user->account_type->value,
                'type_label' => $user->account_type->label(),
                'email' => $user->email,
                'email_verified' => $user->email === null || $user->email_verified_at !== null,
                'phone' => $phones->display($user->phone),
                'phone_verified' => $user->phone === null || $user->phone_verified_at !== null,
                'two_factor' => $user->hasTwoFactorEnabled(),
                'two_factor_required' => $user->requiresTwoFactor(),
                'last_login_at' => $user->last_login_at?->toIso8601String(),
                'active_sessions' => $user->deviceSessions()->active()->count(),
            ],
            'memberships' => $user->memberships->map(fn ($m) => [
                'company' => $m->company->name,
                'role' => $m->role->label(),
                'joined_at' => $m->joined_at?->toIso8601String(),
            ])->values(),
        ]);
    }
}

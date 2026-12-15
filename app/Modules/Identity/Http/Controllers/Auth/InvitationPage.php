<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Auth;

use App\Modules\Identity\Actions\Invitations\AcceptInvitation;
use App\Modules\Identity\Support\PhoneNumbers;
use Inertia\Inertia;
use Inertia\Response;

final class InvitationPage
{
    public function __invoke(string $token, AcceptInvitation $accept, PhoneNumbers $phones): Response
    {
        $invitation = $accept->find($token);
        $state = $invitation?->state() ?? 'missing';

        return Inertia::render('auth/AcceptInvitation', [
            'token' => $token,
            'state' => $state,
            'message' => $state === 'pending' ? null : AcceptInvitation::message($state),
            'invitation' => $invitation && $state === 'pending' ? [
                'company' => $invitation->company->name,
                'role' => $invitation->role->label(),
                'email' => $invitation->email,
                'phone' => $phones->mask($invitation->phone),
                'first_name' => $invitation->first_name,
                'last_name' => $invitation->last_name,
                'expires_at' => $invitation->expires_at->toIso8601String(),
            ] : null,
        ]);
    }
}

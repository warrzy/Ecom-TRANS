<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Invitations;

use App\Modules\Audit\Support\AuditLogger;
use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Identity\Contracts\OtpChannel;
use App\Modules\Identity\Models\CompanyInvitation;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\CompanyInvitationNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Relance : nouveau lien (l'ancien devient invalide) et nouvelle échéance.
 * Possible pour une invitation en attente ou expirée, jamais acceptée ou révoquée.
 */
final class ResendInvitation
{
    public function __construct(private readonly AccessGuard $guard, private readonly OtpChannel $sms, private readonly AuditLogger $audit) {}

    /**
     * @return array{invitation: CompanyInvitation, token: string, channel: string}
     */
    public function handle(CompanyInvitation $invitation, User $actor): array
    {
        if (! $this->guard->permissionsOf($actor, $invitation->company_id)->contains('members.create')) {
            throw new AuthorizationException("Vous n'êtes pas autorisé à relancer cette invitation.");
        }
        if (! in_array($invitation->state(), ['pending', 'expired'], true)) {
            throw new InvalidArgumentException('Seule une invitation en attente ou expirée peut être relancée.');
        }

        $token = Str::random(48);
        $invitation->forceFill([
            'token_hash' => CompanyInvitation::hashToken($token),
            'expires_at' => now()->addDays((int) config('identity.invitations.ttl_days', 7)),
        ])->save();

        $url = route('invitations.show', $token);
        $channel = 'none';
        if ($invitation->email !== null) {
            Notification::route('mail', $invitation->email)->notify(new CompanyInvitationNotification($invitation, $url));
            $channel = 'email';
        } elseif ($invitation->phone !== null && $this->sms->isAvailable()) {
            $this->sms->send($invitation->phone, "{$invitation->company->name} vous invite sur TRANSPRO : {$url}");
            $channel = 'sms';
        }

        $this->audit->record('invitation.resent', $actor, $invitation, ['channel' => $channel], $invitation->company_id);

        return ['invitation' => $invitation, 'token' => $token, 'channel' => $channel];
    }
}

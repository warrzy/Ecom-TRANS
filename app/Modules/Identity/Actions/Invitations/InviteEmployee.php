<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Invitations;

use App\Modules\Companies\Models\Company;
use App\Modules\Identity\Contracts\OtpChannel;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\CompanyInvitation;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\CompanyInvitationNotification;
use App\Modules\Identity\Support\SecurityLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Invitation d'un employé par e-mail ou téléphone. Seuls le propriétaire et
 * le directeur d'une compagnie peuvent inviter, et jamais au rôle propriétaire.
 */
final class InviteEmployee
{
    public function __construct(private readonly SecurityLog $log, private readonly OtpChannel $sms) {}

    /**
     * @param  array{email?: string|null, phone?: string|null, first_name?: string|null, last_name?: string|null}  $contact
     * @return array{invitation: CompanyInvitation, token: string}
     */
    public function handle(Company $company, User $inviter, CompanyRole $role, array $contact): array
    {
        $membership = CompanyMembership::query()->where('company_id', $company->id)->where('user_id', $inviter->id)->where('status', 'active')->first();

        if ($membership === null || ! $membership->role->canInvite()) {
            throw new AuthorizationException("Vous n'êtes pas autorisé à inviter des employés dans cette compagnie.");
        }

        if (! in_array($role, CompanyRole::invitable(), true)) {
            throw new InvalidArgumentException('Ce rôle ne peut pas être attribué par invitation.');
        }

        if (empty($contact['email']) && empty($contact['phone'])) {
            throw new InvalidArgumentException('Une adresse e-mail ou un numéro de téléphone est requis.');
        }

        $token = Str::random(48);

        $invitation = CompanyInvitation::query()->create([
            'company_id' => $company->id,
            'email' => isset($contact['email']) ? Str::lower($contact['email']) : null,
            'phone' => $contact['phone'] ?? null,
            'first_name' => $contact['first_name'] ?? null,
            'last_name' => $contact['last_name'] ?? null,
            'role' => $role,
            'token_hash' => CompanyInvitation::hashToken($token),
            'invited_by' => $inviter->id,
            'expires_at' => now()->addDays((int) config('identity.invitations.ttl_days', 7)),
        ]);

        $url = route('invitations.show', $token);

        if ($invitation->email !== null) {
            Notification::route('mail', $invitation->email)->notify(new CompanyInvitationNotification($invitation, $url));
        } elseif ($invitation->phone !== null && $this->sms->isAvailable()) {
            $this->sms->send($invitation->phone, "{$company->name} vous invite sur ECOM TRANS : {$url}");
        }

        $this->log->record(SecurityEventType::InvitationCreated, $inviter, ['invitation_id' => $invitation->id, 'role' => $role->value, 'company_id' => $company->id]);

        return ['invitation' => $invitation, 'token' => $token];
    }
}

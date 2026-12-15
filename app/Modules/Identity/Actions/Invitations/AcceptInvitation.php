<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Invitations;

use App\Modules\Audit\Support\AuditLogger;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\CompanyInvitation;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\WelcomeNotification;
use App\Modules\Identity\Support\SecurityLog;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Activation du compte au premier accès : l'employé choisit son mot de passe.
 * Le lien prouve la possession du canal utilisé (e-mail ou téléphone).
 */
final class AcceptInvitation
{
    public function __construct(private readonly SecurityLog $log, private readonly AuditLogger $audit) {}

    public function find(string $token): ?CompanyInvitation
    {
        return CompanyInvitation::query()->with('company')->where('token_hash', CompanyInvitation::hashToken($token))->first();
    }

    /**
     * @param  array{first_name: string, last_name: string, password: string}  $data
     */
    public function handle(CompanyInvitation $invitation, array $data): User
    {
        if ($invitation->state() !== 'pending') {
            throw new InvalidArgumentException(self::message($invitation->state()));
        }

        $exists = User::query()
            ->when($invitation->email, fn ($q, $email) => $q->whereRaw('LOWER(email) = ?', [$email]))
            ->when(! $invitation->email && $invitation->phone, fn ($q) => $q->where('phone', $invitation->phone))
            ->exists();

        if ($exists) {
            throw new InvalidArgumentException('Un compte existe déjà pour ce contact. Connectez-vous, puis rouvrez ce lien pour rejoindre la compagnie.');
        }

        $user = DB::transaction(function () use ($invitation, $data): User {
            $user = new User([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $invitation->email,
                'phone' => $invitation->phone,
                'password' => $data['password'],
                'country_code' => $invitation->company->country_code->value,
                'timezone' => $invitation->company->timezone,
            ]);
            $user->status = UserStatus::Active;
            $user->account_type = AccountType::Employee;
            $user->email_verified_at = $invitation->email ? now() : null;
            $user->phone_verified_at = ! $invitation->email && $invitation->phone ? now() : null;
            $user->save();

            CompanyMembership::query()->create([
                'company_id' => $invitation->company_id,
                'user_id' => $user->id,
                'role' => $invitation->role,
                'status' => 'active',
                'invited_by' => $invitation->invited_by,
                'joined_at' => now(),
            ]);

            $invitation->forceFill(['accepted_at' => now(), 'accepted_user_id' => $user->id])->save();

            return $user->refresh();
        });

        if ($user->email !== null) {
            $user->notify(new WelcomeNotification('activation', $invitation->company->name));
        }
        $this->audit->record('member.joined', $user, $invitation, ['role' => $invitation->role->value, 'invited_by' => $invitation->invited_by], $invitation->company_id);
        $this->log->record(SecurityEventType::InvitationAccepted, $user, ['invitation_id' => $invitation->id, 'company_id' => $invitation->company_id]);

        return $user;
    }

    public static function message(string $state): string
    {
        return match ($state) {
            'expired' => 'Cette invitation a expiré. Demandez à votre compagnie de vous en envoyer une nouvelle.',
            'revoked' => 'Cette invitation a été révoquée par la compagnie.',
            'accepted' => 'Cette invitation a déjà été utilisée. Connectez-vous avec votre compte.',
            default => 'Invitation introuvable.',
        };
    }
}

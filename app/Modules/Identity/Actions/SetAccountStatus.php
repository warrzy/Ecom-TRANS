<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SecurityLog;
use App\Modules\Identity\Support\SessionTracker;

/**
 * Change le statut d'un compte. Suspension et désactivation révoquent
 * immédiatement toutes les sessions, cookies et jetons API.
 */
final class SetAccountStatus
{
    public function __construct(private readonly SessionTracker $sessions, private readonly SecurityLog $log) {}

    public function handle(User $user, UserStatus $status, ?string $reason = null): void
    {
        $previous = $user->status;
        $user->status = $status;
        $user->status_reason = $reason;
        $user->save();

        if (! $status->canSignIn()) {
            $this->sessions->revokeAll($user);
        }

        $this->log->record(SecurityEventType::AccountStatusChanged, $user, ['from' => $previous->value, 'to' => $status->value]);
    }
}

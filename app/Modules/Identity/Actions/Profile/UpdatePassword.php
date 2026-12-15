<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Profile;

use App\Modules\Identity\Actions\Sessions\RevokeOtherSessions;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SecurityLog;
use Illuminate\Http\Request;

final class UpdatePassword
{
    public function __construct(private readonly SecurityLog $log, private readonly RevokeOtherSessions $revokeOthers) {}

    public function handle(Request $request, User $user, #[\SensitiveParameter] string $password): void
    {
        $user->forceFill(['password' => $password])->save();
        $this->log->record(SecurityEventType::PasswordChanged, $user);

        // Un changement de mot de passe déconnecte les autres appareils.
        $this->revokeOthers->handle($request, $user, log: false);
    }
}

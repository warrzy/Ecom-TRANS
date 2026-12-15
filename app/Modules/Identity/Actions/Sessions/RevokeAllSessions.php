<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Sessions;

use App\Modules\Identity\Actions\Auth\Logout;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SecurityLog;
use App\Modules\Identity\Support\SessionTracker;
use Illuminate\Http\Request;

/** Révocation générale (compromission suspectée) : tous les appareils, cookies et jetons API. */
final class RevokeAllSessions
{
    public function __construct(private readonly SessionTracker $sessions, private readonly SecurityLog $log, private readonly Logout $logout) {}

    public function handle(Request $request, User $user): void
    {
        $count = $this->sessions->revokeAll($user);
        $this->log->record(SecurityEventType::AllSessionsRevoked, $user, ['count' => $count]);
        $this->logout->handle($request, null);
    }
}

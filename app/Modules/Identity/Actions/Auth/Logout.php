<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Auth;

use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SecurityLog;
use App\Modules\Identity\Support\SessionTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class Logout
{
    public function __construct(private readonly SessionTracker $sessions, private readonly SecurityLog $log) {}

    public function handle(Request $request, ?SecurityEventType $reason = SecurityEventType::Logout): void
    {
        $user = $request->user();

        if ($user instanceof User) {
            if ($current = $this->sessions->current($request)) {
                $this->sessions->revoke($current);
            }

            if ($reason !== null) {
                $this->log->record($reason, $user);
            }
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Auth;

use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SecurityLog;
use App\Modules\Identity\Support\SessionTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class CompleteLogin
{
    public function __construct(private readonly SessionTracker $sessions, private readonly SecurityLog $log) {}

    public function handle(Request $request, User $user, bool $remember): void
    {
        Auth::guard('web')->login($user, $remember);

        // Protection contre la fixation de session.
        $request->session()->regenerate();
        $request->session()->forget(['login.id', 'login.remember', 'login.at']);

        $this->sessions->start($user, $request, $remember);
        $user->forceFill(['last_login_at' => now()])->save();
        $this->log->record(SecurityEventType::LoginSucceeded, $user, ['remember' => $remember, 'two_factor' => $user->hasTwoFactorEnabled()]);
    }
}

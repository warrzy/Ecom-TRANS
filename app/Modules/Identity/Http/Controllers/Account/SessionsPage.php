<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Account;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SessionTracker;
use App\Modules\Identity\Support\UserAgent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** L'utilisateur voit l'adresse IP de ses propres sessions ; la visibilité pour les gestionnaires sera régie par les permissions (LOOP 02). */
final class SessionsPage
{
    public function __invoke(Request $request, SessionTracker $tracker): Response
    {
        /** @var User $user */
        $user = $request->user();
        $current = $tracker->current($request);

        return Inertia::render('account/Sessions', [
            'sessions' => $user->deviceSessions()->active()->latest('last_activity_at')->get()->map(fn ($s) => [
                'id' => $s->id,
                'browser' => $s->browser,
                'platform' => $s->platform,
                'device' => $s->device,
                'ip_address' => $s->ip_address,
                'created_at' => $s->created_at->toIso8601String(),
                'last_activity_at' => $s->last_activity_at->toIso8601String(),
                'remember' => $s->remember,
                'current' => $current?->id === $s->id,
            ])->values(),
            'history' => $user->securityEvents()->latest('id')->limit(30)->get()->map(fn ($e) => [
                'id' => $e->id,
                'type' => $e->type->value,
                'label' => $e->type->label(),
                'ip_address' => $e->ip_address,
                'agent' => UserAgent::parse($e->user_agent),
                'created_at' => $e->created_at->toIso8601String(),
            ])->values(),
        ]);
    }
}

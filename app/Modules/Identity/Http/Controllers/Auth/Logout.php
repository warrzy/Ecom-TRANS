<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Auth;

use App\Modules\Identity\Actions\Auth\Logout as LogoutAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class Logout
{
    public function __invoke(Request $request, LogoutAction $logout): RedirectResponse
    {
        $logout->handle($request);

        return redirect()->route('login')->with('status', 'Vous êtes déconnecté.');
    }
}

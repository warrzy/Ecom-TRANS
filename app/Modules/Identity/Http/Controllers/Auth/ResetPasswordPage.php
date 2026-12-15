<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ResetPasswordPage
{
    public function __invoke(Request $request, string $token): Response
    {
        return Inertia::render('auth/ResetPassword', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }
}

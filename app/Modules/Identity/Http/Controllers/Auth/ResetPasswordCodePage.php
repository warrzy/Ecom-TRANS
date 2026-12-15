<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ResetPasswordCodePage
{
    public function __invoke(Request $request): Response
    {
        return Inertia::render('auth/ResetPasswordCode', [
            'phone' => (string) $request->query('phone', ''),
            'status' => $request->session()->get('status'),
        ]);
    }
}

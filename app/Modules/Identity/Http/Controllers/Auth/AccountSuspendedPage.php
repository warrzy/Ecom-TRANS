<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Auth;

use Inertia\Inertia;
use Inertia\Response;

final class AccountSuspendedPage
{
    public function __invoke(): Response
    {
        return Inertia::render('auth/AccountSuspended');
    }
}

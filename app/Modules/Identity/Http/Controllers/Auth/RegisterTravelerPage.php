<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Auth;

use App\Modules\Core\Enums\Country;
use App\Modules\Identity\Support\PhoneNumbers;
use Inertia\Inertia;
use Inertia\Response;

final class RegisterTravelerPage
{
    public function __invoke(PhoneNumbers $phones): Response
    {
        return Inertia::render('auth/RegisterTraveler', [
            'countries' => Country::options(),
            'phoneCountries' => $phones->options(),
        ]);
    }
}

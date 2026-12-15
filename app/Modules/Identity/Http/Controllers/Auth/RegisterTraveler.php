<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Auth;

use App\Modules\Identity\Actions\Auth\CompleteLogin;
use App\Modules\Identity\Actions\Registration\RegisterTraveler as RegisterTravelerAction;
use App\Modules\Identity\Http\Requests\RegisterTravelerRequest;
use Illuminate\Http\RedirectResponse;

final class RegisterTraveler
{
    public function __invoke(RegisterTravelerRequest $request, RegisterTravelerAction $register, CompleteLogin $login): RedirectResponse
    {
        /** @var array{first_name: string, last_name: string, email?: string|null, phone?: string|null, password: string, country_code: string} $data */
        $data = $request->safe()->only(['first_name', 'last_name', 'email', 'phone', 'password', 'country_code']);
        $user = $register->handle($data);
        $login->handle($request, $user, false);

        $next = $user->email !== null ? route('verification.notice') : route('phone.verification.notice');

        return redirect($next)->with('success', 'Bienvenue sur ECOM TRANS ! Votre compte voyageur est créé.');
    }
}

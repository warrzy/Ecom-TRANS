<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Auth;

use App\Modules\Identity\Actions\Registration\SubmitCompanyApplication;
use App\Modules\Identity\Http\Requests\RegisterCompanyRequest;
use Illuminate\Http\RedirectResponse;

final class RegisterCompany
{
    public function __invoke(RegisterCompanyRequest $request, SubmitCompanyApplication $submit): RedirectResponse
    {
        $submit->handle($request->safe()->except(['terms', 'website', 'password_confirmation']));

        return redirect()->route('login')->with('status', 'Votre demande est enregistrée. ECOM TOUCH va l\'examiner : vous recevrez un e-mail dès l\'activation de votre espace compagnie.');
    }
}

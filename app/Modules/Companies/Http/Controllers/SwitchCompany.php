<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers;

use App\Modules\Companies\Models\Company;
use App\Modules\Companies\Support\ActiveCompany;
use App\Modules\Identity\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Change la compagnie active (droits, menus et données rechargés à la requête suivante). */
final class SwitchCompany
{
    public function __invoke(Request $request, Company $company, ActiveCompany $active): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $active->switch($user, $company, $request->session());
        } catch (AuthorizationException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('space')->with('success', "Compagnie active : {$company->name}.");
    }
}

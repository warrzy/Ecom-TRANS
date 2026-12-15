<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Auth;

use App\Modules\Identity\Actions\Auth\RequestPasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class SendPasswordReset
{
    public function __invoke(Request $request, RequestPasswordReset $reset): RedirectResponse
    {
        $request->validate(['identifier' => ['required', 'string', 'max:255'], 'website' => ['prohibited']]);

        $identifier = (string) $request->input('identifier');
        $channel = $reset->handle($identifier);

        if ($channel === 'phone') {
            return redirect()->route('password.code', ['phone' => $identifier])->with('status', RequestPasswordReset::NEUTRAL_MESSAGE);
        }

        return back()->with('status', RequestPasswordReset::NEUTRAL_MESSAGE);
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Companies\Support;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use InvalidArgumentException;

/**
 * Exécute une action de l'espace compagnie et traduit ses refus métier en
 * message à l'écran (le refus est aussi garanti côté serveur par l'action).
 */
final class WorkspaceAction
{
    /**
     * @param  Closure(): mixed  $action
     */
    public static function run(Closure $action, string $success, ?string $redirect = null): RedirectResponse
    {
        try {
            $action();
        } catch (AuthorizationException|InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return ($redirect !== null ? redirect($redirect) : back())->with('success', $success);
    }
}

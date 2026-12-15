<?php

declare(strict_types=1);

namespace App\Modules\Core\Http\Controllers;

use Illuminate\Contracts\View\View;

/** Page hors ligne autonome (aucune donnée utilisateur), mise en cache par le service worker. */
final class OfflinePageController
{
    public function __invoke(): View
    {
        return view('offline');
    }
}

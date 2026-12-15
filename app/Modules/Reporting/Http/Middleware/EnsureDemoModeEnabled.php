<?php

declare(strict_types=1);

namespace App\Modules\Reporting\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hides demonstration pages entirely (404) unless demo mode is enabled.
 * Demo mode is always off in production (config/ecomtrans.php).
 */
final class EnsureDemoModeEnabled
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('ecomtrans.demo.enabled'), 404);

        return $next($request);
    }
}

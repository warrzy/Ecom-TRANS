<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Platform;

use App\Modules\Identity\Models\CompanyApplication;
use Inertia\Inertia;
use Inertia\Response;

/** Demandes d'inscription (consultation ; la validation à l'écran arrive en LOOP 03). */
final class PlatformApplications
{
    public function __invoke(): Response
    {
        return Inertia::render('platform/Applications', [
            'applications' => CompanyApplication::query()->with('user')->latest('id')->limit(100)->get()->map(fn (CompanyApplication $a) => [
                'id' => $a->id,
                'company_name' => $a->company_name,
                'country_code' => $a->country_code,
                'city' => $a->city,
                'fleet_size' => $a->fleet_size,
                'status' => $a->status->value,
                'status_label' => $a->status->label(),
                'manager' => $a->user->full_name,
                'created_at' => $a->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }
}

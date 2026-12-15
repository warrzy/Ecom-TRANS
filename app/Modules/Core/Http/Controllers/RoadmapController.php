<?php

declare(strict_types=1);

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Support\ModuleRegistry;
use Inertia\Inertia;
use Inertia\Response;

final class RoadmapController
{
    public function __invoke(ModuleRegistry $modules): Response
    {
        /** @var list<array{id: string, title: string, status: string}> $loops */
        $loops = config('ecomtrans.loops', []);

        return Inertia::render('roadmap/Index', [
            'loops' => $loops,
            'modules' => [
                'active' => $modules->active(),
                'planned' => $modules->planned(),
            ],
        ]);
    }
}

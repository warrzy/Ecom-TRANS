<?php

declare(strict_types=1);

arch('no debugging leftovers')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'die', 'print_r'])
    ->not->toBeUsed();

arch('modules use strict types')
    ->expect('App\Modules')
    ->toUseStrictTypes();

arch('controllers are thin and invokable final classes')
    ->expect('App\Modules\*\Http\Controllers')
    ->toBeFinal()
    ->toHaveMethod('__invoke');

arch('enums live in Enums namespaces')
    ->expect('App\Modules\*\Enums')
    ->toBeEnums();

arch('tenancy does not depend on the HTTP layer')
    ->expect('App\Modules\Tenancy')
    ->not->toUse('Illuminate\Http\Request');

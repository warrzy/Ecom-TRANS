<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Tests Feature : application complète + base PostgreSQL de test (transactions).
| Tests Unit : classes pures, sans démarrage de Laravel sauf besoin explicite.
*/
pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
pest()->extend(TestCase::class)->in('Unit', 'Arch');

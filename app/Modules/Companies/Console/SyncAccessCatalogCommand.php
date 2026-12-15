<?php

declare(strict_types=1);

namespace App\Modules\Companies\Console;

use App\Modules\Companies\Support\SyncAccessCatalog;
use Illuminate\Console\Command;

final class SyncAccessCatalogCommand extends Command
{
    protected $signature = 'access:sync';

    protected $description = 'Synchronise les permissions et les rôles système avec le catalogue TRANSPRO';

    public function handle(SyncAccessCatalog $sync): int
    {
        $result = $sync->handle();
        $this->info("{$result['permissions']} permissions et {$result['roles']} rôles système synchronisés.");

        return self::SUCCESS;
    }
}

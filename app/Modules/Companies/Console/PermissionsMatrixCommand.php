<?php

declare(strict_types=1);

namespace App\Modules\Companies\Console;

use App\Modules\Companies\Access\PermissionsMatrixDocument;
use Illuminate\Console\Command;

final class PermissionsMatrixCommand extends Command
{
    protected $signature = 'access:matrix';

    protected $description = 'Affiche la matrice des permissions au format Markdown (docs/PERMISSIONS_MATRIX.md)';

    public function handle(): int
    {
        $this->output->write(PermissionsMatrixDocument::render());

        return self::SUCCESS;
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Exceptions;

use RuntimeException;

final class MissingTenantException extends RuntimeException
{
    public function __construct(string $message = 'Aucune compagnie (tenant) active pour cette opération.')
    {
        parent::__construct($message);
    }
}

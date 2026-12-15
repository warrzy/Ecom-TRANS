<?php

declare(strict_types=1);

namespace App\Modules\Identity\Exceptions;

use RuntimeException;

final class OtpDeliveryUnavailable extends RuntimeException
{
    public function __construct()
    {
        parent::__construct("L'envoi de codes par SMS n'est pas encore disponible. Utilisez votre adresse e-mail.");
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Identity\Enums;

enum ApplicationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}

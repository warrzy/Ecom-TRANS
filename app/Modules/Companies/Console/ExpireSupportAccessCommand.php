<?php

declare(strict_types=1);

namespace App\Modules\Companies\Console;

use App\Modules\Companies\Actions\Support\RevokeSupportAccess;
use App\Modules\Identity\Enums\MembershipStatus;
use App\Modules\Identity\Models\CompanyMembership;
use Illuminate\Console\Command;

/**
 * Clôture des accès support expirés (l'accès est déjà refusé dès l'échéance ;
 * cette tâche retire les rôles et trace la fin dans les journaux).
 */
final class ExpireSupportAccessCommand extends Command
{
    protected $signature = 'access:expire-support';

    protected $description = 'Clôture les accès support ECOM TOUCH arrivés à échéance';

    public function handle(RevokeSupportAccess $revoke): int
    {
        $count = 0;
        CompanyMembership::query()->with('company')
            ->where('kind', CompanyMembership::KIND_SUPPORT)
            ->where('status', MembershipStatus::Active->value)
            ->where('expires_at', '<=', now())
            ->each(function (CompanyMembership $membership) use ($revoke, &$count): void {
                $revoke->handle(null, $membership);
                $count++;
            });

        $this->info("{$count} accès support clôturé(s).");

        return self::SUCCESS;
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Identity\Console;

use App\Modules\Identity\Actions\Registration\ReviewCompanyApplication;
use App\Modules\Identity\Enums\ApplicationStatus;
use App\Modules\Identity\Models\CompanyApplication;
use Illuminate\Console\Command;

/**
 * Validation administrative des demandes de compagnie, en attendant
 * l'interface de super administration (LOOP 03).
 */
final class ReviewCompanyApplicationsCommand extends Command
{
    protected $signature = 'identity:company-applications
        {--approve= : Identifiant de la demande à valider}
        {--reject= : Identifiant de la demande à refuser}
        {--reason= : Motif du refus}';

    protected $description = 'Liste, valide ou refuse les demandes d\'inscription de compagnies';

    public function handle(ReviewCompanyApplication $review): int
    {
        if ($id = $this->option('approve')) {
            $company = $review->approve(CompanyApplication::query()->findOrFail($id));
            $this->info("Demande #{$id} validée : compagnie « {$company->name} » créée (#{$company->id}).");

            return self::SUCCESS;
        }

        if ($id = $this->option('reject')) {
            $review->reject(CompanyApplication::query()->findOrFail($id), (string) ($this->option('reason') ?: 'Dossier incomplet'));
            $this->info("Demande #{$id} refusée.");

            return self::SUCCESS;
        }

        $this->table(['#', 'Compagnie', 'Pays', 'Ville', 'Responsable', 'Reçue le'], CompanyApplication::query()
            ->with('user')
            ->where('status', ApplicationStatus::Pending)
            ->oldest()
            ->get()
            ->map(fn (CompanyApplication $a) => [$a->id, $a->company_name, $a->country_code, $a->city, $a->user->full_name.' <'.$a->user->email.'>', $a->created_at?->format('d/m/Y H:i')])
            ->all());

        return self::SUCCESS;
    }
}

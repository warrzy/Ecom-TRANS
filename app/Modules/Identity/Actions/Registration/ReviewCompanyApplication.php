<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Registration;

use App\Modules\Audit\Support\AuditLogger;
use App\Modules\Companies\Enums\CompanyStatus;
use App\Modules\Companies\Models\Company;
use App\Modules\Core\Enums\Country;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Identity\Enums\ApplicationStatus;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\CompanyApplication;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\CompanyApplicationReviewed;
use App\Modules\Identity\Support\SecurityLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Validation administrative d'une demande de compagnie (ECOM TOUCH).
 * L'interface de super administration arrive en LOOP 03 ; l'action est
 * disponible dès maintenant (commande artisan identity:company-applications).
 */
final class ReviewCompanyApplication
{
    public function __construct(private readonly SecurityLog $log, private readonly AuditLogger $audit) {}

    public function approve(CompanyApplication $application, ?User $reviewer = null): Company
    {
        $this->assertPending($application);

        $company = DB::transaction(function () use ($application, $reviewer): Company {
            $country = Country::from($application->country_code);

            $company = Company::query()->create([
                'name' => $application->company_name,
                'slug' => Str::slug($application->company_name).'-'.Str::lower(Str::random(4)),
                'legal_name' => $application->legal_name,
                'country_code' => $country,
                'currency' => $country->currency(),
                'timezone' => $country->timezone(),
                'status' => CompanyStatus::Active,
            ]);

            CompanyMembership::query()->create([
                'company_id' => $company->id,
                'user_id' => $application->user_id,
                'role' => CompanyRole::Owner,
                'status' => 'active',
                'joined_at' => now(),
            ]);

            $manager = $application->user;
            $manager->status = UserStatus::Active;
            $manager->account_type = AccountType::CompanyManager;
            $manager->current_company_id = $company->id;
            $manager->save();

            $application->forceFill([
                'status' => ApplicationStatus::Approved,
                'reviewed_by' => $reviewer?->id,
                'reviewed_at' => now(),
                'company_id' => $company->id,
            ])->save();

            return $company;
        });

        $this->log->record(SecurityEventType::CompanyApplicationReviewed, $application->user, ['decision' => 'approved', 'company_id' => $company->id]);
        $this->audit->record('company.approved', $reviewer, $company, ['application_id' => $application->id], false);
        $application->user->notify(new CompanyApplicationReviewed($application));

        return $company;
    }

    public function reject(CompanyApplication $application, string $reason, ?User $reviewer = null): void
    {
        $this->assertPending($application);

        DB::transaction(function () use ($application, $reason, $reviewer): void {
            $application->forceFill([
                'status' => ApplicationStatus::Rejected,
                'reviewed_by' => $reviewer?->id,
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
            ])->save();

            $application->user->status = UserStatus::Disabled;
            $application->user->status_reason = 'Demande de compagnie refusée';
            $application->user->save();
        });

        $this->log->record(SecurityEventType::CompanyApplicationReviewed, $application->user, ['decision' => 'rejected']);
        $this->audit->record('company.rejected', $reviewer, $application, ['application_id' => $application->id], false);
        $application->user->notify(new CompanyApplicationReviewed($application));
    }

    private function assertPending(CompanyApplication $application): void
    {
        if ($application->status !== ApplicationStatus::Pending) {
            throw new InvalidArgumentException('Cette demande a déjà été traitée.');
        }
    }
}

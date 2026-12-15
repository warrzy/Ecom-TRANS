<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Registration;

use App\Modules\Identity\Enums\AccountType;
use App\Modules\Identity\Enums\ApplicationStatus;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\CompanyApplication;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\CompanyApplicationReceived;
use App\Modules\Identity\Support\SecurityLog;
use Illuminate\Support\Facades\DB;

/**
 * Demande d'inscription d'une compagnie : le responsable obtient un compte
 * « en attente », sans accès tant qu'ECOM TOUCH n'a pas validé la demande.
 */
final class SubmitCompanyApplication
{
    public function __construct(private readonly SecurityLog $log) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): CompanyApplication
    {
        $application = DB::transaction(function () use ($data): CompanyApplication {
            $user = new User([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'country_code' => $data['country_code'],
                'city' => $data['city'],
            ]);
            $user->status = UserStatus::Pending;
            $user->account_type = AccountType::CompanyManager;
            $user->save();

            return CompanyApplication::query()->create([
                'user_id' => $user->id,
                'company_name' => $data['company_name'],
                'legal_name' => $data['legal_name'] ?? null,
                'country_code' => $data['country_code'],
                'city' => $data['city'],
                'fleet_size' => $data['fleet_size'] ?? null,
                'message' => $data['message'] ?? null,
                'status' => ApplicationStatus::Pending,
            ]);
        });

        $this->log->record(SecurityEventType::CompanyApplicationSubmitted, $application->user, ['application_id' => $application->id]);
        $application->user->sendEmailVerificationNotification();
        $application->user->notify(new CompanyApplicationReceived($application));

        return $application;
    }
}

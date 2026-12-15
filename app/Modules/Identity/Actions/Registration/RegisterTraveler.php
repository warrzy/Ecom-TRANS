<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Registration;

use App\Modules\Identity\Actions\Profile\SendPhoneVerificationCode;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\WelcomeNotification;
use App\Modules\Identity\Support\SecurityLog;
use Illuminate\Support\Facades\DB;

/**
 * Inscription publique d'un voyageur. Le type de compte et le statut sont
 * fixés ici : aucune donnée de la requête ne peut les influencer.
 */
final class RegisterTraveler
{
    public function __construct(private readonly SecurityLog $log, private readonly SendPhoneVerificationCode $phoneCode) {}

    /**
     * @param  array{first_name: string, last_name: string, email?: string|null, phone?: string|null, password: string, country_code: string}  $data
     */
    public function handle(array $data): User
    {
        $user = DB::transaction(function () use ($data): User {
            $user = new User([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'country_code' => $data['country_code'],
            ]);
            $user->status = UserStatus::Active;
            $user->account_type = AccountType::Traveler;
            $user->save();

            return $user->refresh();
        });

        $this->log->record(SecurityEventType::AccountRegistered, $user, ['account_type' => AccountType::Traveler->value]);
        $user->sendEmailVerificationNotification();
        if ($user->email !== null) {
            $user->notify(new WelcomeNotification);
        }

        if ($user->phone !== null) {
            $this->phoneCode->handleQuietly($user);
        }

        return $user;
    }
}

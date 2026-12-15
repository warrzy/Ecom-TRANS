<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Companies\Models\Company;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\CompanyInvitation;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Comptes déterministes pour les tests Playwright (base ecomtrans_e2e).
 * Ne s'exécute jamais en production.
 */
class E2eSeeder extends Seeder
{
    public const PASSWORD = 'E2e-Passw0rd-2026';

    public const TOTP_SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('E2eSeeder est interdit en production.');
        }

        $this->call(DemoCompaniesSeeder::class);

        $make = fn (string $key, array $attrs = []) => User::factory()->create([
            'first_name' => ucfirst($key), 'last_name' => 'E2E', 'email' => "{$key}@e2e.test", 'password' => self::PASSWORD, ...$attrs,
        ]);

        $make('voyageur', ['phone' => '+22670000010']);
        $make('sessions', ['phone' => '+22670000011']);
        $make('securite', ['phone' => '+22670000012']);
        $make('profil', ['phone' => '+22670000013']);
        $make('reset', ['phone' => '+22670000014']);
        $make('mobile', ['phone' => '+22670000015']);
        $make('suspendu', ['phone' => '+22670000016', 'status' => UserStatus::Suspended]);

        $mfa = $make('mfa', ['phone' => '+22670000017']);
        $mfa->forceFill(['two_factor_secret' => self::TOTP_SECRET, 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => []])->save();

        $owner = $make('proprietaire', ['phone' => '+22670000018', 'account_type' => AccountType::CompanyManager]);
        $owner->forceFill(['two_factor_secret' => self::TOTP_SECRET, 'two_factor_confirmed_at' => now()])->save();
        $company = Company::query()->where('slug', 'sahel-express')->firstOrFail();
        CompanyMembership::query()->create(['company_id' => $company->id, 'user_id' => $owner->id, 'role' => CompanyRole::Owner, 'status' => 'active', 'joined_at' => now()]);

        // Compte ECOM TOUCH (super administrateur de la plateforme, 2FA).
        $platform = $make('plateforme', ['phone' => '+22670000020', 'account_type' => AccountType::PlatformAdmin]);
        $platform->forceFill(['platform_role' => 'super_admin', 'two_factor_secret' => self::TOTP_SECRET, 'two_factor_confirmed_at' => now()])->save();

        // Collaborateur de deux compagnies avec des rôles différents (LOOP 02).
        $multi = $make('multi', ['phone' => '+22670000019', 'account_type' => AccountType::Employee]);
        $second = Company::query()->where('slug', '!=', 'sahel-express')->orderBy('id')->firstOrFail();
        CompanyMembership::query()->create(['company_id' => $company->id, 'user_id' => $multi->id, 'role' => CompanyRole::Cashier, 'status' => 'active', 'joined_at' => now()]);
        CompanyMembership::query()->create(['company_id' => $second->id, 'user_id' => $multi->id, 'role' => CompanyRole::AgencyManager, 'status' => 'active', 'joined_at' => now()]);

        foreach (['valide' => now()->addDays(7), 'expiree' => now()->subDay()] as $name => $expires) {
            CompanyInvitation::query()->create([
                'company_id' => $company->id, 'email' => "invite-{$name}@e2e.test", 'role' => CompanyRole::Cashier,
                'token_hash' => CompanyInvitation::hashToken("e2e-invitation-{$name}"), 'invited_by' => $owner->id, 'expires_at' => $expires,
            ]);
        }
    }
}

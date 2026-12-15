<?php

declare(strict_types=1);

namespace App\Modules\Identity;

use App\Modules\Core\Support\ModuleServiceProvider;
use App\Modules\Identity\Console\ReviewCompanyApplicationsCommand;
use App\Modules\Identity\Contracts\OtpChannel;
use App\Modules\Identity\Models\ApiToken;
use App\Modules\Identity\Otp\ArrayOtpChannel;
use App\Modules\Identity\Otp\FileOtpChannel;
use App\Modules\Identity\Otp\MailPreviewOtpChannel;
use App\Modules\Identity\Otp\NullOtpChannel;
use App\Modules\Identity\Support\PhoneNumbers;
use App\Modules\Identity\Support\TwoFactorAuthenticator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;

final class IdentityServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PhoneNumbers::class);
        $this->app->singleton(TwoFactorAuthenticator::class);
        $this->app->singleton(OtpChannel::class, fn (): OtpChannel => $this->makeOtpChannel());
    }

    public function boot(): void
    {
        parent::boot();

        // Jetons API rattachés à un appareil (LOOP 02).
        Sanctum::usePersonalAccessTokenModel(ApiToken::class);

        if ($this->app->runningInConsole()) {
            $this->commands([ReviewCompanyApplicationsCommand::class]);
        }

        // Protection contre les attaques automatisées (par IP), en plus des verrous par identifiant.
        RateLimiter::for('auth', fn (Request $r) => Limit::perMinute((int) config('identity.login.max_attempts_per_ip', 20))->by('auth|'.$r->ip()));
        // API : par jeton (ou IP) — compatible terminaux de guichet à fort volume.
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(120)->by($r->user()?->getAuthIdentifier() ?? $r->ip()));
        RateLimiter::for('registration', fn (Request $r) => Limit::perHour(10)->by('registration|'.$r->ip()));
        RateLimiter::for('password-reset', fn (Request $r) => [
            Limit::perMinute(3)->by('reset|'.$r->ip()),
            Limit::perHour(10)->by('reset-id|'.sha1(mb_strtolower((string) $r->input('identifier')))),
        ]);
    }

    private function makeOtpChannel(): OtpChannel
    {
        $driver = (string) config('identity.otp.driver', 'null');

        // Jamais de livraison simulée en production.
        if ($this->app->isProduction() && $driver !== 'null') {
            Log::warning('identity.otp.driver de test ignoré en production', ['driver' => $driver]);

            return new NullOtpChannel;
        }

        return match ($driver) {
            'array' => new ArrayOtpChannel,
            'file' => new FileOtpChannel(storage_path('framework/otp-outbox')),
            'mail' => new MailPreviewOtpChannel((string) config('identity.otp.preview_address')),
            default => new NullOtpChannel,
        };
    }
}

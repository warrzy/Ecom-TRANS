<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use App\Modules\Companies\Models\Company;
use App\Modules\Identity\Database\Factories\UserFactory;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Notifications\ResetPasswordNotification;
use App\Modules\Identity\Notifications\VerifyEmailNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $uuid
 * @property string $first_name
 * @property string $last_name
 * @property string|null $email
 * @property Carbon|null $email_verified_at
 * @property string|null $phone
 * @property Carbon|null $phone_verified_at
 * @property string $password
 * @property UserStatus $status
 * @property string|null $status_reason
 * @property AccountType $account_type
 * @property string|null $country_code
 * @property string|null $city
 * @property string $locale
 * @property string $timezone
 * @property string|null $avatar_path
 * @property array<string, mixed>|null $preferences
 * @property string|null $two_factor_secret
 * @property list<string>|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property int|null $two_factor_last_timestep
 * @property Carbon|null $last_login_at
 * @property string|null $remember_token
 * @property int|null $current_company_id
 * @property string|null $platform_role
 * @property-read string $full_name
 * @property-read string|null $avatar_url
 */
#[Fillable(['first_name', 'last_name', 'email', 'phone', 'password', 'country_code', 'city', 'locale', 'timezone', 'preferences'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_last_timestep'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /** Rôles Spatie : garde web, attribués par compagnie (mode teams). */
    protected string $guard_name = 'web';

    public const DEFAULT_PREFERENCES = [
        'notifications' => ['email' => true, 'sms' => true, 'whatsapp' => false, 'marketing' => false],
        'display' => ['theme' => 'auto', 'density' => 'comfortable'],
    ];

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            $user->uuid ??= (string) Str::uuid7();
            $user->email = $user->email !== null ? Str::lower(trim($user->email)) : null;
        });

        static::updating(function (User $user): void {
            if ($user->isDirty('email') && $user->email !== null) {
                $user->email = Str::lower(trim($user->email));
            }
        });
    }

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatus::class,
            'account_type' => AccountType::class,
            'preferences' => 'array',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
        ];
    }

    /**
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim($this->first_name.' '.$this->last_name));
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null);
    }

    public function hasTwoFactorEnabled(): bool
    {
        // Lecture brute : robuste pour une instance tout juste créée (mode strict Eloquent).
        return ($this->attributes['two_factor_secret'] ?? null) !== null
            && ($this->attributes['two_factor_confirmed_at'] ?? null) !== null;
    }

    public function requiresTwoFactor(): bool
    {
        /** @var list<string> $required */
        $required = config('identity.two_factor.required_for', []);

        if (in_array($this->account_type->value, $required, true) || $this->platformRole() !== null) {
            return true;
        }

        /** @var list<string> $roles */
        $roles = config('identity.two_factor.required_for_roles', []);

        return $roles !== [] && $this->memberships()->where('status', 'active')->whereIn('role', $roles)->exists();
    }

    /**
     * @return array{notifications: array<string, bool>, display: array<string, string>}
     */
    public function resolvedPreferences(): array
    {
        /** @var array{notifications: array<string, bool>, display: array<string, string>} $merged */
        $merged = array_replace_recursive(self::DEFAULT_PREFERENCES, $this->preferences ?? []);

        return $merged;
    }

    /**
     * Laravel's MustVerifyEmail: an account without e-mail has nothing to verify.
     */
    public function hasVerifiedEmail(): bool
    {
        return $this->email === null || $this->email_verified_at !== null;
    }

    public function getEmailForVerification(): string
    {
        return (string) $this->email;
    }

    public function getEmailForPasswordReset(): string
    {
        return (string) $this->email;
    }

    public function sendEmailVerificationNotification(): void
    {
        if ($this->email !== null) {
            $this->notify(new VerifyEmailNotification);
        }
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /**
     * @return BelongsToMany<Company, $this>
     */
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_memberships')
            ->withPivot(['role', 'status', 'kind', 'joined_at', 'expires_at'])
            ->withTimestamps();
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function currentCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'current_company_id');
    }

    public function platformRole(): ?PlatformRole
    {
        $value = $this->getAttributes()['platform_role'] ?? null;

        return is_string($value) ? PlatformRole::tryFrom($value) : null;
    }

    public function hasPlatformPermission(string $permission): bool
    {
        return in_array($permission, $this->platformRole()?->permissions() ?? [], true);
    }

    /**
     * @return HasMany<CompanyMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(CompanyMembership::class);
    }

    /**
     * @return HasMany<UserSession, $this>
     */
    public function deviceSessions(): HasMany
    {
        return $this->hasMany(UserSession::class);
    }

    /**
     * @return HasMany<SecurityEvent, $this>
     */
    public function securityEvents(): HasMany
    {
        return $this->hasMany(SecurityEvent::class);
    }
}

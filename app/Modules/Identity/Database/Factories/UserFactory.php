<?php

declare(strict_types=1);

namespace App\Modules\Identity\Database\Factories;

use App\Modules\Identity\Enums\AccountType;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'phone' => '+22670'.str_pad((string) fake()->unique()->numberBetween(0, 999999), 6, '0', STR_PAD_LEFT),
            'phone_verified_at' => now(),
            'password' => static::$password ??= 'Secret-Passw0rd',
            'status' => UserStatus::Active,
            'account_type' => AccountType::Traveler,
            'country_code' => 'BF',
            'remember_token' => Str::random(10),
        ];
    }

    public function configure(): static
    {
        // Instances identiques à celles chargées depuis la base (mode strict Eloquent).
        return $this->afterCreating(fn (User $user) => $user->refresh());
    }

    public function unverified(): static
    {
        return $this->state(['email_verified_at' => null, 'phone_verified_at' => null]);
    }

    public function status(UserStatus $status): static
    {
        return $this->state(['status' => $status]);
    }

    public function type(AccountType $type): static
    {
        return $this->state(['account_type' => $type]);
    }

    public function withoutPhone(): static
    {
        return $this->state(['phone' => null, 'phone_verified_at' => null]);
    }
}

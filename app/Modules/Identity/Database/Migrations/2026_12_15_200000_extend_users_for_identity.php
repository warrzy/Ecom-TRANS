<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('name');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->uuid('uuid')->nullable()->unique()->after('id');
            $table->string('first_name', 80)->after('uuid');
            $table->string('last_name', 80)->after('first_name');
            $table->string('email')->nullable()->change();
            $table->string('phone', 20)->nullable()->unique()->after('email_verified_at');
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
            $table->string('status', 20)->default('active')->index();
            $table->string('account_type', 30)->default('traveler')->index();
            $table->char('country_code', 2)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('locale', 5)->default('fr');
            $table->string('timezone', 64)->default('Africa/Ouagadougou');
            $table->string('avatar_path')->nullable();
            $table->jsonb('preferences')->nullable();
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->unsignedBigInteger('two_factor_last_timestep')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('status_reason')->nullable();
        });

        // Unicité insensible à la casse des e-mails.
        DB::statement('CREATE UNIQUE INDEX users_email_lower_unique ON users (LOWER(email)) WHERE email IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS users_email_lower_unique');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'uuid', 'first_name', 'last_name', 'phone', 'phone_verified_at', 'status', 'account_type', 'country_code', 'city',
                'locale', 'timezone', 'avatar_path', 'preferences', 'two_factor_secret', 'two_factor_recovery_codes',
                'two_factor_confirmed_at', 'two_factor_last_timestep', 'last_login_at', 'status_reason',
            ]);
            $table->string('name')->default('');
        });
    }
};

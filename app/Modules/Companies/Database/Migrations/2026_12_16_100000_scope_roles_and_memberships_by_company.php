<?php

declare(strict_types=1);

use App\Modules\Companies\Support\SyncAccessCatalog;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * LOOP 02 — rôles Spatie par compagnie (mode « teams », clé company_id),
 * cycle de vie des appartenances, compagnie active mémorisée, rôles de plateforme.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Deux cas : base créée avant la LOOP 02 (tables Spatie sans équipe) ou
        // base neuve (tables créées directement en mode teams par la migration Spatie).
        $legacy = ! Schema::hasColumn('roles', 'company_id');

        Schema::table('roles', function (Blueprint $table) use ($legacy): void {
            if ($legacy) {
                $table->dropUnique('roles_name_guard_name_unique');
                $table->unsignedBigInteger('company_id')->nullable()->after('id');
            } else {
                $table->dropUnique(['company_id', 'name', 'guard_name']);
                $table->dropIndex('roles_team_foreign_key_index');
            }
            $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
            $table->index('company_id', 'roles_team_foreign_key_index');
            $table->string('label', 80)->nullable();
            $table->string('description', 255)->nullable();
            $table->boolean('is_system')->default(false);
        });
        // Un nom unique par compagnie, rôles système (company_id NULL) compris.
        DB::statement('CREATE UNIQUE INDEX roles_company_name_guard_unique ON roles (company_id, name, guard_name) NULLS NOT DISTINCT');

        foreach (['model_has_roles' => ['role_id', 'model_has_roles_role_model_type_primary'], 'model_has_permissions' => ['permission_id', 'model_has_permissions_permission_model_type_primary']] as $tableName => [$pivot, $primary]) {
            if ($legacy) {
                DB::table($tableName)->delete(); // aucune attribution n'existait avant la LOOP 02
                Schema::table($tableName, function (Blueprint $table) use ($primary): void {
                    $table->dropPrimary($primary);
                });
                Schema::table($tableName, function (Blueprint $table) use ($pivot, $primary, $tableName): void {
                    $table->unsignedBigInteger('company_id');
                    $table->index('company_id', $tableName.'_team_foreign_key_index');
                    $table->primary(['company_id', $pivot, 'model_id', 'model_type'], $primary);
                });
            }
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
            });
        }

        Schema::table('company_memberships', function (Blueprint $table): void {
            $table->string('kind', 20)->default('member')->after('status');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('status_reason', 255)->nullable();
            $table->timestamp('last_active_at')->nullable();
            $table->index(['user_id', 'status']);
            $table->index(['company_id', 'status']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('current_company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('platform_role', 30)->nullable()->index();
        });

        app(SyncAccessCatalog::class)->handle();

        // Rattrapage : chaque appartenance existante reçoit son rôle principal.
        $roles = DB::table('roles')->whereNull('company_id')->pluck('id', 'name');
        foreach (DB::table('company_memberships')->get(['company_id', 'user_id', 'role']) as $m) {
            if (isset($roles[$m->role])) {
                DB::table('model_has_roles')->insertOrIgnore([
                    'role_id' => $roles[$m->role], 'model_type' => (new User)->getMorphClass(), 'model_id' => $m->user_id, 'company_id' => $m->company_id,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('current_company_id');
            $table->dropColumn('platform_role');
        });
        Schema::table('company_memberships', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'status']);
            $table->dropIndex(['company_id', 'status']);
            $table->dropColumn(['kind', 'expires_at', 'suspended_at', 'revoked_at', 'status_reason', 'last_active_at']);
        });
        // Les tables Spatie restent en mode teams (configuration) ; seuls les ajouts sont retirés.
        foreach (['model_has_roles', 'model_has_permissions'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropForeign(['company_id']);
            });
        }
        DB::statement('DROP INDEX IF EXISTS roles_company_name_guard_unique');
        Schema::table('roles', function (Blueprint $table): void {
            $table->dropForeign(['company_id']);
            $table->dropColumn(['label', 'description', 'is_system']);
            $table->unique(['company_id', 'name', 'guard_name']);
        });
    }
};

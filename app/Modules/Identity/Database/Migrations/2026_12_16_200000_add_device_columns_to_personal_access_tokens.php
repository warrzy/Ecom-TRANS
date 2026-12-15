<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jetons API = appareils (application mobile, caisse Android, terminal Windows…).
        Schema::table('personal_access_tokens', function (Blueprint $table): void {
            $table->uuid('device_id')->nullable()->after('name');
            $table->string('platform', 20)->nullable()->after('device_id');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->index(['tokenable_type', 'tokenable_id', 'device_id']);
        });
    }

    public function down(): void
    {
        Schema::table('personal_access_tokens', function (Blueprint $table): void {
            $table->dropIndex(['tokenable_type', 'tokenable_id', 'device_id']);
            $table->dropColumn(['device_id', 'platform', 'ip_address', 'user_agent']);
        });
    }
};

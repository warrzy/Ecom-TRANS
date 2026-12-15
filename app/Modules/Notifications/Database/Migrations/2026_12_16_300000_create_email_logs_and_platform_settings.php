<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Journal des e-mails transactionnels (jamais le contenu : modèle, destinataire, statut).
        Schema::create('email_logs', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('template', 80);
            $table->string('recipient', 190);
            $table->string('subject', 190)->nullable();
            $table->string('status', 20)->index(); // sending, sent, failed, suppressed
            $table->string('dedupe_key', 190)->nullable()->index();
            $table->string('message_id', 190)->nullable();
            $table->string('mailer', 40)->nullable();
            $table->unsignedSmallInteger('attempts')->default(1);
            $table->string('error', 500)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'created_at']);
        });

        // Réglages de la plateforme modifiables depuis /super-admin (valeurs chiffrées).
        Schema::create('platform_settings', function (Blueprint $table): void {
            $table->string('key', 80)->primary();
            $table->text('value');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
        Schema::dropIfExists('email_logs');
    }
};

<?php

declare(strict_types=1);

namespace App\Modules\Audit\Support;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SecurityLog;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Écrit dans le journal d'audit (append-only). Les propriétés sont
 * assainies : aucun mot de passe, code, jeton ou secret n'est conservé.
 */
final class AuditLogger
{
    public function __construct(private readonly TenantContext $tenant) {}

    /**
     * @param  array<string, mixed>  $properties
     * @param  int|false|null  $companyId  null = compagnie active ; false = événement de plateforme
     */
    public function record(string $action, ?User $actor = null, ?Model $subject = null, array $properties = [], int|false|null $companyId = null): void
    {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        DB::table('audit_logs')->insert([
            'uuid' => (string) Str::uuid7(),
            'company_id' => $companyId === false ? null : ($companyId ?? $this->tenant->id()),
            'actor_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject !== null ? Str::snake(class_basename($subject)) : null,
            'subject_id' => $subject?->getKey(),
            'properties' => $properties === [] ? null : json_encode(SecurityLog::sanitize($properties), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'ip_address' => $request?->ip(),
            'user_agent' => $request !== null ? Str::limit((string) $request->userAgent(), 250, '') : null,
            'created_at' => now(),
        ]);
    }
}

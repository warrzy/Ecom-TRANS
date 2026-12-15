<?php

declare(strict_types=1);

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Audit\Support\AuditLogger;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

final class RecordTenantJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function handle(TenantContext $tenant): void
    {
        Cache::put('job-tenant', $tenant->id());
        Cache::put('job-team', app(PermissionRegistrar::class)->getPermissionsTeamId());
    }
}

it('runs queued jobs in the company that dispatched them, then restores the context', function () {
    config(['queue.default' => 'sync']);
    $a = company('Sahel Express');
    $b = company('Kanaga Voyages');
    $tenant = app(TenantContext::class);

    $tenant->runAs($a, function (): void {
        RecordTenantJob::dispatch();
    });
    expect(Cache::get('job-tenant'))->toBe($a->id)->and(Cache::get('job-team'))->toBe($a->id);

    $tenant->runAs($b, function () use ($b, $tenant) {
        RecordTenantJob::dispatch();
        expect($tenant->id())->toBe($b->id); // contexte de la requête restauré après le job
    });
    expect(Cache::get('job-tenant'))->toBe($b->id);

    RecordTenantJob::dispatch();
    expect(Cache::get('job-tenant'))->toBeNull();
});

it('embeds the active company in every queued payload', function () {
    config(['queue.default' => 'database']);
    $a = company();

    app(TenantContext::class)->runAs($a, function (): void {
        RecordTenantJob::dispatch();
    });

    $payload = json_decode((string) DB::table('jobs')->value('payload'), true);
    expect($payload['tenant_company_id'])->toBe($a->id);
});

it('keeps each company\'s audit log private, sanitized and append-only', function () {
    $a = company('Sahel Express');
    $b = company('Kanaga Voyages');
    $user = member($a, CompanyRole::Owner);
    $tenant = app(TenantContext::class);

    app(AuditLogger::class)->record('test.event', $user, null, ['password' => 'Secret-123', 'otp' => '123456', 'note' => 'visible'], $a->id);
    app(AuditLogger::class)->record('test.event', $user, null, [], $b->id);

    $log = $tenant->runAs($a, fn () => AuditLog::query()->sole());
    expect($log->properties)->toBe(['note' => 'visible'])
        ->and(AuditLog::query()->count())->toBe(0) // sans compagnie active : rien
        ->and(fn () => $log->update(['action' => 'falsifié']))->toThrow(LogicException::class)
        ->and(fn () => $log->delete())->toThrow(LogicException::class);
});

it('namespaces cache keys and files per company', function () {
    $tenant = app(TenantContext::class);
    $a = company('Sahel Express');
    $b = company('Kanaga Voyages');

    $keyA = $tenant->runAs($a, fn () => $tenant->key('stats'));
    $keyB = $tenant->runAs($b, fn () => $tenant->key('stats'));

    expect($keyA)->not->toBe($keyB)
        ->and($tenant->runAs($a, fn () => $tenant->storagePath('exports/x.csv')))->toBe("tenants/{$a->id}/exports/x.csv");
});

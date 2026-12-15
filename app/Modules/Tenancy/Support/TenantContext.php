<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Support;

use App\Modules\Companies\Models\Company;
use App\Modules\Tenancy\Exceptions\MissingTenantException;
use Closure;

/**
 * Holds the tenant (company) of the current request, job or command.
 *
 * Registered as a scoped binding so it is reset between requests and
 * queued jobs. Without a tenant and outside landlord mode, tenant-owned
 * queries return nothing (secure by default).
 */
final class TenantContext
{
    private ?int $companyId = null;

    private bool $landlord = false;

    public function set(Company|int $company): void
    {
        $this->companyId = $company instanceof Company ? $company->id : $company;
    }

    public function forget(): void
    {
        $this->companyId = null;
    }

    public function id(): ?int
    {
        return $this->companyId;
    }

    public function check(): bool
    {
        return $this->companyId !== null;
    }

    /**
     * @throws MissingTenantException
     */
    public function idOrFail(): int
    {
        return $this->companyId ?? throw new MissingTenantException;
    }

    /**
     * Namespaces a cache / lock / rate-limit key for the active tenant.
     */
    public function key(string $key): string
    {
        return 'tenant:'.$this->idOrFail().':'.$key;
    }

    /**
     * Storage path prefix for tenant files: tenants/{id}/{path}.
     */
    public function storagePath(string $path = ''): string
    {
        return rtrim('tenants/'.$this->idOrFail().'/'.ltrim($path, '/'), '/');
    }

    public function isLandlord(): bool
    {
        return $this->landlord;
    }

    /**
     * Run a callback scoped to the given tenant, restoring the previous state.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function runAs(Company|int $company, Closure $callback): mixed
    {
        [$previousId, $previousLandlord] = [$this->companyId, $this->landlord];
        $this->set($company);
        $this->landlord = false;

        try {
            return $callback();
        } finally {
            [$this->companyId, $this->landlord] = [$previousId, $previousLandlord];
        }
    }

    /**
     * Run a callback with tenant scoping lifted (super administration,
     * cross-tenant reporting, maintenance commands). Use sparingly.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function runAsLandlord(Closure $callback): mixed
    {
        $previous = $this->landlord;
        $this->landlord = true;

        try {
            return $callback();
        } finally {
            $this->landlord = $previous;
        }
    }
}

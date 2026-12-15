<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Concerns;

use App\Modules\Companies\Models\Company;
use App\Modules\Tenancy\Exceptions\MissingTenantException;
use App\Modules\Tenancy\Scopes\TenantScope;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Makes an Eloquent model tenant-owned:
 *  - every query is filtered on company_id (TenantScope);
 *  - company_id is filled from the TenantContext on create;
 *  - changing company_id of an existing record is refused.
 *
 * @mixin Model
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(static function (Model $model): void {
            $context = app(TenantContext::class);

            if ($model->getAttribute('company_id') === null) {
                $model->setAttribute('company_id', $context->idOrFail());

                return;
            }

            if (! $context->isLandlord() && (int) $model->getAttribute('company_id') !== $context->id()) {
                throw new MissingTenantException('Création refusée : la compagnie ne correspond pas au tenant actif.');
            }
        });

        static::updating(static function (Model $model): void {
            if ($model->isDirty('company_id') && ! app(TenantContext::class)->isLandlord()) {
                throw new MissingTenantException('Le transfert d\'un enregistrement vers une autre compagnie est interdit.');
            }
        });
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}

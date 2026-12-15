<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Scopes;

use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * @implements Scope<Model>
 */
final class TenantScope implements Scope
{
    /**
     * @param  Builder<covariant Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(TenantContext::class);

        if ($context->isLandlord()) {
            return;
        }

        $column = $model->qualifyColumn('company_id');

        if (! $context->check()) {
            // Secure by default: no tenant, no rows.
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($column, $context->id());
    }
}

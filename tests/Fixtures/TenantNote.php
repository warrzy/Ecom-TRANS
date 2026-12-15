<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Modèle de test minimal pour vérifier l'isolation multi-tenant.
 *
 * @property int $id
 * @property int $company_id
 * @property string $body
 */
final class TenantNote extends Model
{
    use BelongsToTenant;

    protected $table = 'tenant_notes';

    protected $fillable = ['body', 'company_id'];
}

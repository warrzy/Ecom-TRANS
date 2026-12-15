<?php

declare(strict_types=1);

namespace App\Modules\Companies\Models;

use App\Modules\Companies\Database\Factories\CompanyFactory;
use App\Modules\Companies\Enums\CompanyStatus;
use App\Modules\Core\Enums\Country;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A transport company. Each company is a tenant: every tenant-owned record
 * carries a company_id and is isolated through BelongsToTenant.
 *
 * @property int $id
 * @property string $uuid
 * @property string $name
 * @property string $slug
 * @property string|null $legal_name
 * @property Country $country_code
 * @property string $currency
 * @property string $timezone
 * @property CompanyStatus $status
 * @property array<string, mixed>|null $settings
 * @property Carbon|null $created_at
 */
#[Fillable(['name', 'slug', 'legal_name', 'country_code', 'currency', 'timezone', 'status', 'settings'])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (Company $company): void {
            $company->uuid ??= (string) Str::uuid7();
            $company->slug ??= Str::slug($company->name);
        });
    }

    protected static function newFactory(): CompanyFactory
    {
        return CompanyFactory::new();
    }

    public function isActive(): bool
    {
        return $this->status === CompanyStatus::Active;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'country_code' => Country::class,
            'status' => CompanyStatus::class,
            'settings' => 'array',
        ];
    }
}

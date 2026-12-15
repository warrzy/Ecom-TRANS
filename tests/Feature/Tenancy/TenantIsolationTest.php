<?php

declare(strict_types=1);

use App\Modules\Companies\Models\Company;
use App\Modules\Tenancy\Exceptions\MissingTenantException;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\Fixtures\TenantNote;

beforeEach(function () {
    Schema::create('tenant_notes', function (Blueprint $table) {
        $table->id();
        $table->foreignId('company_id')->constrained()->cascadeOnDelete();
        $table->string('body');
        $table->timestamps();
    });

    $this->context = app(TenantContext::class);
    $this->a = Company::factory()->create(['name' => 'Alpha Voyages']);
    $this->b = Company::factory()->create(['name' => 'Beta Transports']);

    $this->context->runAs($this->a, fn () => TenantNote::create(['body' => 'note A']));
    $this->context->runAs($this->b, fn () => TenantNote::create(['body' => 'note B']));
});

it('fills company_id from the active tenant', function () {
    $note = $this->context->runAs($this->a, fn () => TenantNote::create(['body' => 'x']));

    expect($note->company_id)->toBe($this->a->id);
});

it('only returns the active tenant rows', function () {
    expect($this->context->runAs($this->a, fn () => TenantNote::pluck('body')->all()))->toBe(['note A'])
        ->and($this->context->runAs($this->b, fn () => TenantNote::pluck('body')->all()))->toBe(['note B']);
});

it('cannot reach another tenant record by id', function () {
    $noteB = $this->context->runAs($this->b, fn () => TenantNote::first());

    expect($this->context->runAs($this->a, fn () => TenantNote::find($noteB->id)))->toBeNull();
});

it('returns nothing without a tenant (secure by default)', function () {
    expect(TenantNote::count())->toBe(0);
});

it('refuses to create a record without a tenant', function () {
    TenantNote::create(['body' => 'orphan']);
})->throws(MissingTenantException::class);

it('refuses to create a record for another tenant', function () {
    $this->context->runAs($this->a, fn () => TenantNote::create(['body' => 'x', 'company_id' => $this->b->id]));
})->throws(MissingTenantException::class);

it('refuses to move a record to another tenant', function () {
    $this->context->runAs($this->a, function () {
        $note = TenantNote::first();
        $note->company_id = $this->b->id;
        $note->save();
    });
})->throws(MissingTenantException::class);

it('lets landlord mode see every tenant explicitly', function () {
    expect($this->context->runAsLandlord(fn () => TenantNote::count()))->toBe(2)
        ->and(TenantNote::count())->toBe(0);
});

it('restores the previous tenant after runAs', function () {
    $this->context->set($this->a);
    $this->context->runAs($this->b, fn () => null);

    expect($this->context->id())->toBe($this->a->id);
});

it('namespaces cache keys and storage paths per tenant', function () {
    $this->context->set($this->a);

    expect($this->context->key('stats'))->toBe("tenant:{$this->a->id}:stats")
        ->and($this->context->storagePath('tickets/1.pdf'))->toBe("tenants/{$this->a->id}/tickets/1.pdf");
});

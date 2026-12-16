<?php

use App\Models\Billing;
use App\Models\Consumer;
use App\Models\DeferredCredit;
use App\Models\ExtraMaterialCounter;
use App\Models\Material;
use App\Models\MaterialStock;
use App\Models\Tariff;
use App\Models\User;

function ematMaterial(array $overrides = []): Material
{
    return Material::create([
        'code' => 'PIPE-1',
        'name' => 'Pipe 1in',
        'amount' => 300,
        'is_shown' => true,
        ...$overrides,
    ]);
}

test('administrators can manage the materials catalog', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post('/materials', ['code' => 'VALVE-1', 'name' => 'Valve', 'amount' => 150, 'is_shown' => 1])
        ->assertSessionHas('success');

    $this->assertDatabaseHas('materials', ['name' => 'Valve', 'code' => 'VALVE-1']);

    $material = Material::query()->where('name', 'Valve')->first();

    $this->actingAs($admin)
        ->patch("/materials/{$material->id}", ['name' => 'Valve 1in', 'amount' => 175])
        ->assertSessionHas('success');

    expect($material->refresh()->name)->toBe('Valve 1in')
        ->and((float) $material->amount)->toBe(175.0)
        ->and($material->is_shown)->toBeFalse();

    $this->actingAs($admin)
        ->delete("/materials/{$material->id}")
        ->assertSessionHas('success');

    expect($material->refresh()->is_shown)->toBeFalse();
});

test('cashiers cannot manage the catalog but can view materials', function () {
    $cashier = User::factory()->cashier()->create();
    ematMaterial();

    $this->actingAs($cashier)->get('/materials')->assertOk();

    $this->actingAs($cashier)
        ->post('/materials', ['name' => 'Nope', 'amount' => 10])
        ->assertForbidden();
});

test('stock entries affect the computed balance and can be voided', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post('/materials/stock', ['material_name' => 'Pipe 1in', 'quantity' => 10])
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->post('/materials/stock', ['material_name' => 'Pipe 1in', 'quantity' => -3])
        ->assertSessionHas('success');

    $entry = MaterialStock::query()->orderByDesc('id')->first();

    $this->actingAs($admin)
        ->patch("/materials/stock/{$entry->id}/void")
        ->assertSessionHas('success');

    $balance = MaterialStock::query()
        ->where('exported', true)
        ->where('material_name', 'Pipe 1in')
        ->sum('quantity');

    expect((float) $balance)->toBe(10.0);
});

test('charging extra materials creates an EMAT credit split over three bills', function () {
    $cashier = User::factory()->cashier()->create();
    $consumer = Consumer::factory()->create();
    $material = ematMaterial();

    $this->actingAs($cashier)
        ->post('/materials/charge-extra', [
            'consumer_id' => $consumer->id,
            'material_id' => $material->id,
        ])
        ->assertSessionHas('success');

    $this->assertDatabaseHas('deferred_credits', [
        'consumer_id' => $consumer->id,
        'credit_tag' => 'EMAT',
        'items' => 'PIPE-1',
        'amount' => 300,
    ]);

    $counter = ExtraMaterialCounter::query()->where('consumer_id', $consumer->id)->first();

    expect($counter)->not->toBeNull()
        ->and((float) $counter->amount)->toBe(100.0)
        ->and($counter->count)->toBe(0)
        ->and($counter->is_shown)->toBeTrue();

    // A second active plan is refused.
    $this->actingAs($cashier)
        ->post('/materials/charge-extra', [
            'consumer_id' => $consumer->id,
            'material_id' => $material->id,
        ])
        ->assertSessionHas('error');
});

test('generated bills carry one extra-materials installment and advance the counter', function () {
    $admin = User::factory()->admin()->create();
    $consumer = Consumer::factory()->create();
    $material = ematMaterial();

    $this->actingAs($admin)
        ->post('/materials/charge-extra', [
            'consumer_id' => $consumer->id,
            'material_id' => $material->id,
        ])
        ->assertSessionHas('success');

    Tariff::factory()->create(['type' => Tariff::TYPE_RESIDENTIAL, 'consume' => 10, 'rate' => 200]);

    $bill = Billing::factory()->pending()->create([
        'consumer_id' => $consumer->id,
        'account_no' => $consumer->account_no,
        'prev_reading' => 100,
        'new_reading' => 110,
        'consume' => 10,
        'rate' => 200,
        'extra_materials' => 0,
        'due_date' => now()->addDays(5)->toDateString(),
    ]);

    $this->actingAs($admin)
        ->post('/billing/generate', ['ids' => [$bill->id]])
        ->assertSessionHas('success');

    expect((float) $bill->refresh()->extra_materials)->toBe(100.0);

    $counter = ExtraMaterialCounter::query()->where('consumer_id', $consumer->id)->first();

    expect($counter->count)->toBe(1)
        ->and($counter->is_shown)->toBeTrue();
});

test('paying the EMAT credit in full hides the counter', function () {
    $cashier = User::factory()->cashier()->create();
    $consumer = Consumer::factory()->create();
    $material = ematMaterial();

    $this->actingAs($cashier)
        ->post('/materials/charge-extra', [
            'consumer_id' => $consumer->id,
            'material_id' => $material->id,
        ])
        ->assertSessionHas('success');

    $credit = DeferredCredit::query()->where('credit_tag', 'EMAT')->first();

    $this->actingAs($cashier)
        ->post('/cashier/collect-deferred', [
            'deferred_credit_id' => $credit->id,
            'amount' => 300,
            'tendered' => 300,
        ])
        ->assertSessionHas('success');

    $counter = ExtraMaterialCounter::query()->where('consumer_id', $consumer->id)->first();

    expect($counter->is_shown)->toBeFalse();
});

test('administrators can void an EMAT charge and its counter', function () {
    $admin = User::factory()->admin()->create();
    $consumer = Consumer::factory()->create();
    $material = ematMaterial();

    $this->actingAs($admin)
        ->post('/materials/charge-extra', [
            'consumer_id' => $consumer->id,
            'material_id' => $material->id,
        ])
        ->assertSessionHas('success');

    $credit = DeferredCredit::query()->where('credit_tag', 'EMAT')->first();

    $this->actingAs($admin)
        ->patch("/materials/emat/{$credit->id}/void")
        ->assertSessionHas('success');

    expect($credit->refresh()->exported)->toBeFalse()
        ->and(ExtraMaterialCounter::query()->where('consumer_id', $consumer->id)->first()->is_shown)->toBeFalse();
});

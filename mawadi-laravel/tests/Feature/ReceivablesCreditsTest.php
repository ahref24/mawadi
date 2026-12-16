<?php

use App\Models\Consumer;
use App\Models\DeferredCredit;
use App\Models\Receivable;
use App\Models\RegistrationFee;
use App\Models\User;

test('administrators can record and void receivables', function () {
    $admin = User::factory()->admin()->create();
    $consumer = Consumer::factory()->create();

    $this->actingAs($admin)
        ->post('/receivables', [
            'consumer_id' => $consumer->id,
            'amount' => 500,
            'billing_ref' => 'REG-1',
        ])
        ->assertSessionHas('success');

    $receivable = Receivable::query()->first();

    $this->assertDatabaseHas('receivables', [
        'consumer_id' => $consumer->id,
        'account_no' => $consumer->account_no,
        'amount' => 500,
        'exported' => true,
    ]);

    $this->actingAs($admin)
        ->patch("/receivables/{$receivable->id}", ['amount' => 450])
        ->assertSessionHas('success');

    expect((float) $receivable->refresh()->amount)->toBe(450.0);

    $this->actingAs($admin)
        ->delete("/receivables/{$receivable->id}")
        ->assertSessionHas('success');

    expect($receivable->refresh()->exported)->toBeFalse();

    // Settled receivables can no longer be edited.
    $this->actingAs($admin)
        ->patch("/receivables/{$receivable->id}", ['amount' => 100])
        ->assertSessionHas('error');
});

test('cashiers can view receivables but not manage them', function () {
    $cashier = User::factory()->cashier()->create();
    $consumer = Consumer::factory()->create();
    Receivable::create([
        'consumer_id' => $consumer->id,
        'account_no' => $consumer->account_no,
        'amount' => 200,
        'exported' => true,
    ]);

    $this->actingAs($cashier)
        ->get('/receivables')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Receivables/Index')
            ->has('receivables.data', 1)
            ->where('summary.open_total', fn ($value) => (float) $value === 200.0));

    $this->actingAs($cashier)
        ->post('/receivables', ['consumer_id' => $consumer->id, 'amount' => 10])
        ->assertForbidden();
});

test('administrators can manage registration fees', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post('/receivables/registration-fees', ['name' => 'New connection', 'amount' => 1000])
        ->assertSessionHas('success');

    $fee = RegistrationFee::query()->first();

    expect($fee)->not->toBeNull()
        ->and($fee->is_active)->toBeTrue();

    $this->actingAs($admin)
        ->patch("/receivables/registration-fees/{$fee->id}/toggle")
        ->assertSessionHas('success');

    expect($fee->refresh()->is_active)->toBeFalse();
});

test('administrators can record and void deferred credits', function () {
    $admin = User::factory()->admin()->create();
    $consumer = Consumer::factory()->create();

    $this->actingAs($admin)
        ->post('/credits', [
            'consumer_id' => $consumer->id,
            'amount' => 240,
            'credit_tag' => 'reg',
            'items' => 'Registration',
        ])
        ->assertSessionHas('success');

    $credit = DeferredCredit::query()->first();

    $this->assertDatabaseHas('deferred_credits', [
        'consumer_id' => $consumer->id,
        'credit_tag' => 'REG',
        'amount' => 240,
    ]);

    $this->actingAs($admin)
        ->patch("/credits/{$credit->id}", [
            'amount' => 200,
            'credit_tag' => 'EMAT',
            'items' => 'Pipe',
        ])
        ->assertSessionHas('success');

    expect((float) $credit->refresh()->amount)->toBe(200.0)
        ->and($credit->credit_tag)->toBe('EMAT');

    $this->actingAs($admin)
        ->delete("/credits/{$credit->id}")
        ->assertSessionHas('success');

    expect($credit->refresh()->exported)->toBeFalse();
});

test('credits workspace lists open balances with tag totals', function () {
    $admin = User::factory()->admin()->create();
    $consumer = Consumer::factory()->create();

    DeferredCredit::create([
        'consumer_id' => $consumer->id,
        'account_no' => $consumer->account_no,
        'amount' => 120,
        'credit_tag' => 'REG',
        'exported' => true,
    ]);
    DeferredCredit::create([
        'consumer_id' => $consumer->id,
        'account_no' => $consumer->account_no,
        'amount' => 999,
        'credit_tag' => 'REG',
        'exported' => false,
    ]);

    $this->actingAs($admin)
        ->get('/credits')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Credits/Index')
            ->has('credits.data', 1)
            ->where('summary.reg_open_total', fn ($value) => (float) $value === 120.0));
});

<?php

use App\Models\Billing;
use App\Models\Consumer;
use App\Models\Tariff;
use App\Models\User;

function pendingBilling(array $billing = [], array $consumer = []): Billing
{
    $consumer = Consumer::factory()->create($consumer);
    Tariff::factory()->create([
        'type' => Tariff::TYPE_RESIDENTIAL,
        'consume' => 10,
        'rate' => 220,
    ]);

    $pending = Billing::factory()->pending()->create([
        'consumer_id' => $consumer->id,
        'account_no' => $consumer->account_no,
        'prev_reading' => 100,
        'new_reading' => 110,
        'consume' => 10,
        'rate' => 220,
        'due_date' => '2026-12-25',
        ...$billing,
    ]);

    Billing::factory()->create([
        'consumer_id' => $consumer->id,
        'account_no' => $consumer->account_no,
        'prev_reading' => 110,
        'arrears' => 0,
    ]);

    return $pending;
}

test('administrators can generate a bill and update the next cycle arrears', function () {
    $admin = User::factory()->admin()->create();
    $billing = pendingBilling();

    $this->actingAs($admin)
        ->post('/billing/generate', ['ids' => [$billing->id]])
        ->assertRedirect(route('billing.index', ['status' => 'C']))
        ->assertSessionHas('success');

    $billing->refresh();

    expect($billing->status)->toBe(Billing::STATUS_FOR_CASHIER)
        ->and($billing->billed_by)->toBe($admin->username)
        ->and($billing->billed_at)->not->toBeNull()
        ->and((float) $billing->penalty)->toBe(0.0);

    $next = Billing::query()
        ->where('consumer_id', $billing->consumer_id)
        ->where('status', Billing::STATUS_OPEN)
        ->first();

    expect((float) $next->arrears)->toBe(242.0);
});

test('past due bills store the assessed ten percent penalty', function () {
    $admin = User::factory()->admin()->create();
    $billing = pendingBilling(['due_date' => '2020-01-01']);

    $this->actingAs($admin)->post('/billing/generate', ['ids' => [$billing->id]]);

    expect((float) $billing->refresh()->penalty)->toBe(22.0);
});

test('bill generation is rejected for open cycles', function () {
    $admin = User::factory()->admin()->create();
    $consumer = Consumer::factory()->create();
    $open = Billing::factory()->create([
        'consumer_id' => $consumer->id,
        'account_no' => $consumer->account_no,
    ]);

    $this->actingAs($admin)
        ->post('/billing/generate', ['ids' => [$open->id]])
        ->assertSessionHas('error');

    expect($open->refresh()->status)->toBe(Billing::STATUS_OPEN);
});

test('administrators can view the billing workspace', function () {
    $admin = User::factory()->admin()->create();
    pendingBilling();

    $this->actingAs($admin)
        ->get('/billing')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Billing/Index')
            ->where('status', 'NP')
            ->has('billings.data', 1)
            ->has('summary'));
});

test('single invoice returns a pdf', function () {
    $admin = User::factory()->admin()->create();
    $billing = pendingBilling();
    $billing->update(['status' => Billing::STATUS_FOR_CASHIER]);

    $response = $this->actingAs($admin)->get("/billing/{$billing->id}/invoice");

    $response->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $content = $response->getContent();
    preg_match('/\/MediaBox\s*\[0(?:\.0+)? 0(?:\.0+)? ([\d.]+) ([\d.]+)\]/', $content, $matches);

    expect($content)->toStartWith('%PDF')
        ->and((float) ($matches[1] ?? 0))->toBeGreaterThan(610)
        ->and((float) ($matches[1] ?? 0))->toBeLessThan(615);
});

test('batch invoice returns a pdf for selected bills', function () {
    $admin = User::factory()->admin()->create();
    $billing = pendingBilling();
    $billing->update(['status' => Billing::STATUS_FOR_CASHIER]);

    $response = $this->actingAs($admin)->get('/billing/batch-invoice?ids='.$billing->id);

    $response->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $content = $response->getContent();
    preg_match('/\/MediaBox\s*\[0(?:\.0+)? 0(?:\.0+)? ([\d.]+) ([\d.]+)\]/', $content, $matches);

    expect($content)->toStartWith('%PDF')
        ->and((float) ($matches[1] ?? 0))->toBeGreaterThan(638)
        ->and((float) ($matches[1] ?? 0))->toBeLessThan(644);
});

test('batch invoice refuses selections above the print limit', function () {
    $admin = User::factory()->admin()->create();
    Billing::factory()->count(301)->forCashier()->create();

    $this->actingAs($admin)
        ->get('/billing/batch-invoice')
        ->assertStatus(422)
        ->assertSee('Too many bills for one PDF')
        ->assertSee('301');
});

test('cashiers cannot access the billing workspace or generate bills', function () {
    $cashier = User::factory()->cashier()->create();
    $billing = pendingBilling();

    $this->actingAs($cashier)->get('/billing')->assertForbidden();
    $this->actingAs($cashier)
        ->post('/billing/generate', ['ids' => [$billing->id]])
        ->assertForbidden();
    $this->actingAs($cashier)
        ->get("/billing/{$billing->id}/invoice")
        ->assertForbidden();
});

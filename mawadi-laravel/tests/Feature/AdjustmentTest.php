<?php

use App\Models\Billing;
use App\Models\BillingAdjustment;
use App\Models\Consumer;
use App\Models\User;

function adjustableBill(array $overrides = []): Billing
{
    $consumer = Consumer::factory()->create();

    return Billing::factory()->forCashier()->create([
        'consumer_id' => $consumer->id,
        'account_no' => $consumer->account_no,
        'prev_reading' => 100,
        'new_reading' => 110,
        'consume' => 10,
        'rate' => 200,
        'sc_discount' => 10,
        'ft_discount' => 4,
        'arrears' => 50,
        'installment_balance' => 30,
        'extra_materials' => 0,
        'penalty' => 0,
        'due_date' => now()->addDays(5)->toDateString(),
        ...$overrides,
    ]);
}

test('administrators can adjust billing values with a reason', function () {
    $admin = User::factory()->admin()->create();
    $bill = adjustableBill();

    $this->actingAs($admin)
        ->patch("/adjustments/{$bill->id}", [
            'rate' => 260,
            'arrears' => 0,
            'penalty' => 15,
            'due_date' => '2027-01-15',
            'reason' => 'Corrected rate after tariff audit.',
        ])
        ->assertRedirect(route('adjustments.index', ['billing_id' => $bill->id, 'status' => 'C']))
        ->assertSessionHas('success');

    $bill->refresh();

    expect((float) $bill->rate)->toBe(260.0)
        ->and((float) $bill->arrears)->toBe(0.0)
        ->and((float) $bill->penalty)->toBe(15.0)
        ->and($bill->due_date->toDateString())->toBe('2027-01-15');

    $adjustment = BillingAdjustment::query()->where('billing_id', $bill->id)->first();

    expect($adjustment)->not->toBeNull()
        ->and($adjustment->username)->toBe($admin->username)
        ->and($adjustment->reason)->toBe('Corrected rate after tariff audit.')
        ->and((float) $adjustment->before_values['rate'])->toBe(200.0)
        ->and((float) $adjustment->after_values['rate'])->toBe(260.0);
});

test('consumption follows the readings when not submitted', function () {
    $admin = User::factory()->admin()->create();
    $bill = adjustableBill();

    $this->actingAs($admin)
        ->patch("/adjustments/{$bill->id}", [
            'prev_reading' => 100,
            'new_reading' => 125,
            'reason' => 'Fixed present reading.',
        ])
        ->assertSessionHas('success');

    expect((float) $bill->refresh()->consume)->toBe(25.0);
});

test('adjustments require a reason', function () {
    $admin = User::factory()->admin()->create();
    $bill = adjustableBill();

    $this->actingAs($admin)
        ->patch("/adjustments/{$bill->id}", ['rate' => 999])
        ->assertSessionHasErrors('reason');

    expect((float) $bill->refresh()->rate)->toBe(200.0);
});

test('paid bills cannot be adjusted', function () {
    $admin = User::factory()->admin()->create();
    $bill = adjustableBill(['status' => Billing::STATUS_PAID]);

    $this->actingAs($admin)
        ->patch("/adjustments/{$bill->id}", [
            'rate' => 999,
            'reason' => 'Attempted paid adjustment.',
        ])
        ->assertSessionHas('error');

    expect((float) $bill->refresh()->rate)->toBe(200.0)
        ->and(BillingAdjustment::query()->where('billing_id', $bill->id)->count())->toBe(0);
});

test('cashiers cannot access adjustments', function () {
    $cashier = User::factory()->cashier()->create();
    $bill = adjustableBill();

    $this->actingAs($cashier)->get('/adjustments')->assertForbidden();

    $this->actingAs($cashier)
        ->patch("/adjustments/{$bill->id}", [
            'rate' => 999,
            'reason' => 'Cashier attempt.',
        ])
        ->assertForbidden();
});

test('administrators can view the adjustments workspace', function () {
    $admin = User::factory()->admin()->create();
    $bill = adjustableBill();

    $this->actingAs($admin)
        ->get('/adjustments?billing_id='.$bill->id)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Adjustments/Index')
            ->where('selected.id', $bill->id)
            ->has('billings.data', 1));
});

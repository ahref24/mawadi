<?php

use App\Models\Billing;
use App\Models\Consumer;
use App\Models\Payment;
use App\Models\User;

function disconnectableBill(Consumer $consumer, string $dueDate): Billing
{
    return Billing::factory()->forCashier()->create([
        'consumer_id' => $consumer->id,
        'account_no' => $consumer->account_no,
        'prev_reading' => 100,
        'new_reading' => 110,
        'consume' => 10,
        'rate' => 200,
        'sc_discount' => 0,
        'ft_discount' => 0,
        'arrears' => 0,
        'installment_balance' => 0,
        'extra_materials' => 0,
        'penalty' => 0,
        'due_date' => $dueDate,
    ]);
}

test('disconnection list follows the two-month overdue rule', function () {
    $cashier = User::factory()->cashier()->create();
    $consumer = Consumer::factory()->create();
    disconnectableBill($consumer, now()->subMonths(3)->toDateString());

    $recent = Consumer::factory()->create();
    disconnectableBill($recent, now()->subDay()->toDateString());

    $this->actingAs($cashier)
        ->get('/disconnections')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Disconnections/Index')
            ->has('eligible.data', 1)
            ->where('eligible.data.0.account_no', $consumer->account_no)
            ->where('reconnection_fee', 100));
});

test('cashier can disconnect long-overdue bills', function () {
    $cashier = User::factory()->cashier()->create();
    $consumer = Consumer::factory()->create();
    $bill = disconnectableBill($consumer, now()->subMonths(3)->toDateString());
    $fresh = disconnectableBill($consumer, now()->addDays(5)->toDateString());

    $this->actingAs($cashier)
        ->post("/disconnections/{$consumer->id}/disconnect")
        ->assertSessionHas('success');

    expect($bill->refresh()->status)->toBe(Billing::STATUS_DISCONNECTED)
        ->and($fresh->refresh()->status)->toBe(Billing::STATUS_FOR_CASHIER);
});

test('reconnection collects the fee and returns bills to the cashier queue', function () {
    $cashier = User::factory()->cashier()->create();
    $consumer = Consumer::factory()->create();
    $bill = disconnectableBill($consumer, now()->subMonths(3)->toDateString());
    $bill->update(['status' => Billing::STATUS_DISCONNECTED]);

    $this->actingAs($cashier)
        ->post("/disconnections/{$consumer->id}/reconnect", ['tendered' => 50])
        ->assertSessionHas('error');

    expect($bill->refresh()->status)->toBe(Billing::STATUS_DISCONNECTED);

    $this->actingAs($cashier)
        ->post("/disconnections/{$consumer->id}/reconnect", ['tendered' => 150])
        ->assertSessionHas('success')
        ->assertSessionHas('receipt_no');

    expect($bill->refresh()->status)->toBe(Billing::STATUS_FOR_CASHIER);

    $this->assertDatabaseHas('payments', [
        'payment_status' => Payment::STATUS_OTHER,
        'material_name' => 'RE-CONNECTION',
        'amount' => 100,
        'consumer_id' => $consumer->id,
        'collected_by' => $cashier->username,
    ]);
});

test('reconnection receipt returns a pdf', function () {
    $cashier = User::factory()->cashier()->create();
    $consumer = Consumer::factory()->create();
    $bill = disconnectableBill($consumer, now()->subMonths(3)->toDateString());
    $bill->update(['status' => Billing::STATUS_DISCONNECTED]);

    $this->actingAs($cashier)
        ->post("/disconnections/{$consumer->id}/reconnect", ['tendered' => 100])
        ->assertSessionHas('receipt_no');

    $payment = Payment::query()->where('material_name', 'RE-CONNECTION')->first();

    $response = $this->actingAs($cashier)->get('/cashier/receipt/'.$payment->receipt_no);

    $response->assertOk()->assertHeader('content-type', 'application/pdf');
});

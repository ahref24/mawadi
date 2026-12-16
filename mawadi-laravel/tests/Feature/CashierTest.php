<?php

use App\Models\Billing;
use App\Models\Consumer;
use App\Models\DeferredCredit;
use App\Models\Payment;
use App\Models\Receivable;
use App\Models\User;

function cashierBill(Consumer $consumer, array $overrides = []): Billing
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
        'due_date' => now()->addDays(5)->toDateString(),
        ...$overrides,
    ]);
}

test('cashier can collect a generated bill in full', function () {
    $cashier = User::factory()->cashier()->create();
    $consumer = Consumer::factory()->create();
    $bill = cashierBill($consumer);

    Billing::factory()->create([
        'consumer_id' => $consumer->id,
        'account_no' => $consumer->account_no,
        'prev_reading' => 110,
        'arrears' => 250,
    ]);

    $this->actingAs($cashier)
        ->post('/cashier/collect-billing', [
            'billing_ids' => [$bill->id],
            'tendered' => 250,
        ])
        ->assertRedirect()
        ->assertSessionHas('success')
        ->assertSessionHas('receipt_no');

    $bill->refresh();

    expect($bill->status)->toBe(Billing::STATUS_PAID)
        ->and($bill->account_status)->toBe(Billing::ACCOUNT_PAID)
        ->and($bill->ar)->toBe('N')
        ->and($bill->print_cashier_user)->toBe($cashier->username);

    $payment = Payment::query()->where('billing_id', $bill->id)->first();

    expect($payment)->not->toBeNull()
        ->and($payment->payment_status)->toBe(Payment::STATUS_BILLING)
        ->and((float) $payment->amount)->toBe(200.0)
        ->and((float) $payment->tendered_amount)->toBe(250.0)
        ->and((float) $payment->change_amount)->toBe(50.0)
        ->and($payment->collected_by)->toBe($cashier->username)
        ->and($payment->receipt_no)->not->toBeNull();

    // Arrears rolled into the open cycle are cleared once everything is paid.
    $next = Billing::query()
        ->where('consumer_id', $consumer->id)
        ->where('status', Billing::STATUS_OPEN)
        ->first();

    expect((float) $next->arrears)->toBe(0.0);
});

test('past due bills charge the assessed penalty at collection', function () {
    $cashier = User::factory()->cashier()->create();
    $consumer = Consumer::factory()->create();
    $bill = cashierBill($consumer, ['due_date' => now()->subDay()->toDateString()]);

    $this->actingAs($cashier)
        ->post('/cashier/collect-billing', [
            'billing_ids' => [$bill->id],
            'tendered' => 220,
        ])
        ->assertSessionHas('success');

    $payment = Payment::query()->where('billing_id', $bill->id)->first();

    expect((float) $payment->amount)->toBe(220.0)
        ->and((float) $payment->penalty)->toBe(20.0)
        ->and((float) $bill->refresh()->penalty)->toBe(20.0);
});

test('collection is rejected when tendered amount is below the total', function () {
    $cashier = User::factory()->cashier()->create();
    $consumer = Consumer::factory()->create();
    $bill = cashierBill($consumer);

    $this->actingAs($cashier)
        ->post('/cashier/collect-billing', [
            'billing_ids' => [$bill->id],
            'tendered' => 100,
        ])
        ->assertSessionHas('error');

    expect($bill->refresh()->status)->toBe(Billing::STATUS_FOR_CASHIER)
        ->and(Payment::query()->count())->toBe(0);
});

test('older bills must be settled before newer bills', function () {
    $cashier = User::factory()->cashier()->create();
    $consumer = Consumer::factory()->create();
    $older = cashierBill($consumer);
    $newer = cashierBill($consumer);

    $this->actingAs($cashier)
        ->post('/cashier/collect-billing', [
            'billing_ids' => [$newer->id],
            'tendered' => 200,
        ])
        ->assertSessionHas('error');

    expect($older->refresh()->status)->toBe(Billing::STATUS_FOR_CASHIER)
        ->and($newer->refresh()->status)->toBe(Billing::STATUS_FOR_CASHIER);

    $this->actingAs($cashier)
        ->post('/cashier/collect-billing', [
            'billing_ids' => [$older->id, $newer->id],
            'tendered' => 400,
        ])
        ->assertSessionHas('success');

    $payments = Payment::query()->orderBy('id')->get();

    expect($payments)->toHaveCount(2)
        ->and($payments[0]->receipt_no)->toBe($payments[1]->receipt_no)
        ->and($older->refresh()->status)->toBe(Billing::STATUS_PAID)
        ->and($newer->refresh()->status)->toBe(Billing::STATUS_PAID);
});

test('cashier fine override replaces the assessed penalty', function () {
    $cashier = User::factory()->cashier()->create();
    $consumer = Consumer::factory()->create();
    $bill = cashierBill($consumer, ['due_date' => now()->subDay()->toDateString()]);

    $this->actingAs($cashier)
        ->post('/cashier/collect-billing', [
            'billing_ids' => [$bill->id],
            'tendered' => 205,
            'penalty_override' => 5,
        ])
        ->assertSessionHas('success');

    $payment = Payment::query()->where('billing_id', $bill->id)->first();

    expect((float) $payment->amount)->toBe(205.0)
        ->and((float) $payment->penalty)->toBe(5.0)
        ->and((float) $bill->refresh()->penalty)->toBe(5.0);

    $this->assertDatabaseHas('billing_adjustments', [
        'billing_id' => $bill->id,
        'username' => $cashier->username,
    ]);
});

test('cashier can collect a registration receivable', function () {
    $cashier = User::factory()->cashier()->create();
    $consumer = Consumer::factory()->create();
    $bill = cashierBill($consumer, ['reg_or' => 300]);

    $receivable = Receivable::create([
        'consumer_id' => $consumer->id,
        'account_no' => $consumer->account_no,
        'amount' => 300,
        'exported' => true,
    ]);

    $this->actingAs($cashier)
        ->post('/cashier/collect-billing', [
            'billing_ids' => [$bill->id],
            'tendered' => 200,
        ])
        ->assertSessionHas('success');

    expect((float) $receivable->refresh()->amount)->toBe(0.0)
        ->and($receivable->exported)->toBeFalse();
});

test('cashier can settle receivables and deferred credits directly', function () {
    $cashier = User::factory()->cashier()->create();
    $consumer = Consumer::factory()->create();

    $receivable = Receivable::create([
        'consumer_id' => $consumer->id,
        'account_no' => $consumer->account_no,
        'amount' => 150,
        'exported' => true,
    ]);

    $this->actingAs($cashier)
        ->post('/cashier/collect-receivable', [
            'receivable_id' => $receivable->id,
            'amount' => 100,
            'tendered' => 120,
        ])
        ->assertSessionHas('success');

    expect((float) $receivable->refresh()->amount)->toBe(50.0)
        ->and($receivable->exported)->toBeTrue();

    $credit = DeferredCredit::create([
        'consumer_id' => $consumer->id,
        'account_no' => $consumer->account_no,
        'amount' => 80,
        'credit_tag' => 'REG',
        'exported' => true,
    ]);

    $this->actingAs($cashier)
        ->post('/cashier/collect-deferred', [
            'deferred_credit_id' => $credit->id,
            'amount' => 80,
            'tendered' => 80,
        ])
        ->assertSessionHas('success');

    expect((float) $credit->refresh()->amount)->toBe(0.0)
        ->and($credit->exported)->toBeFalse();

    $this->assertDatabaseHas('payments', [
        'payment_status' => Payment::STATUS_REGISTRATION,
        'collected_by' => $cashier->username,
    ]);
    $this->assertDatabaseHas('payments', [
        'payment_status' => Payment::STATUS_DEFERRED,
        'collected_by' => $cashier->username,
    ]);
});

test('cashier can record walk-in other income', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)
        ->post('/cashier/collect-other', [
            'payer_name' => 'Juan Dela Cruz',
            'description' => 'Pipe',
            'amount' => 75,
            'tendered' => 100,
        ])
        ->assertSessionHas('success');

    $this->assertDatabaseHas('payments', [
        'payment_status' => Payment::STATUS_OTHER,
        'client_name' => 'Juan Dela Cruz',
        'material_name' => 'Pipe',
        'consumer_id' => null,
    ]);
});

test('collection receipt returns a pdf', function () {
    $cashier = User::factory()->cashier()->create();
    $consumer = Consumer::factory()->create();
    $bill = cashierBill($consumer);

    $this->actingAs($cashier)->post('/cashier/collect-billing', [
        'billing_ids' => [$bill->id],
        'tendered' => 200,
    ]);

    $payment = Payment::query()->where('billing_id', $bill->id)->first();

    $response = $this->actingAs($cashier)->get('/cashier/receipt/'.$payment->receipt_no);

    $response->assertOk()->assertHeader('content-type', 'application/pdf');

    $content = $response->getContent();
    preg_match('/\/MediaBox\s*\[0(?:\.0+)? 0(?:\.0+)? ([\d.]+) ([\d.]+)\]/', $content, $matches);

    // Legacy receipt stock is 216 x 148 mm landscape.
    expect($content)->toStartWith('%PDF')
        ->and((float) ($matches[1] ?? 0))->toBeGreaterThan(600)
        ->and((float) ($matches[2] ?? 0))->toBeLessThan(430);
});

test('cashier desk is visible to cashiers and administrators', function () {
    $consumer = Consumer::factory()->create();
    cashierBill($consumer);

    $this->actingAs(User::factory()->cashier()->create())
        ->get('/cashier?consumer_id='.$consumer->id)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Cashier/Index')
            ->where('consumer.id', $consumer->id)
            ->has('bills', 1)
            ->has('summary'));

    $this->actingAs(User::factory()->admin()->create())
        ->get('/cashier')
        ->assertOk();
});

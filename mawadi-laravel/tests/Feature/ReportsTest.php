<?php

use App\Models\Billing;
use App\Models\Consumer;
use App\Models\DeferredCredit;
use App\Models\Payment;
use App\Models\Receivable;
use App\Models\User;

function reportPayment(array $overrides = []): Payment
{
    return Payment::create([
        'account_no' => 'TEST-0001',
        'client_name' => 'Report Tester',
        'amount' => 100,
        'payment_status' => Payment::STATUS_BILLING,
        'exported' => true,
        'paid_on' => today()->toDateString(),
        'paid_at' => now(),
        'collected_by' => 'cashier',
        ...$overrides,
    ]);
}

test('collection summary groups totals by payment status', function () {
    $cashier = User::factory()->cashier()->create();
    reportPayment(['amount' => 200, 'payment_status' => Payment::STATUS_BILLING]);
    reportPayment(['amount' => 50, 'payment_status' => Payment::STATUS_BILLING]);
    reportPayment(['amount' => 75, 'payment_status' => Payment::STATUS_OTHER, 'material_name' => 'RE-CONNECTION']);
    reportPayment(['amount' => 999, 'paid_on' => today()->subDays(5)->toDateString(), 'paid_at' => now()->subDays(5)]);

    $this->actingAs($cashier)
        ->get('/reports')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Reports/Index')
            ->where('collectionsSummary.total', fn ($value) => (float) $value === 325.0)
            ->where('collectionsSummary.count', 3)
            ->has('collectionsByStatus', 2));
});

test('collection summary filters by collector and date range', function () {
    $cashier = User::factory()->cashier()->create();
    reportPayment(['amount' => 100, 'collected_by' => 'cashier']);
    reportPayment(['amount' => 40, 'collected_by' => 'maccom']);

    $this->actingAs($cashier)
        ->get('/reports?collector=maccom')
        ->assertInertia(fn ($page) => $page
            ->where('collectionsSummary.total', fn ($value) => (float) $value === 40.0)
            ->where('collector', 'maccom'));

    $this->actingAs($cashier)
        ->get('/reports?from='.today()->subDays(7).'&to='.today()->subDay())
        ->assertInertia(fn ($page) => $page
            ->where('collectionsSummary.total', fn ($value) => (float) $value === 0.0));
});

test('collections CSV export downloads the filtered rows', function () {
    $cashier = User::factory()->cashier()->create();
    reportPayment(['amount' => 123, 'receipt_no' => 'RCPT-000001']);

    $response = $this->actingAs($cashier)->get('/reports/collections.csv');

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv');
    expect($response->streamedContent())->toContain('RCPT-000001')->toContain('123');
});

test('outstanding report aggregates bills, receivables and credits per consumer', function () {
    $cashier = User::factory()->cashier()->create();
    $consumer = Consumer::factory()->create();
    $other = Consumer::factory()->create();

    Billing::factory()->forCashier()->create([
        'consumer_id' => $consumer->id,
        'account_no' => $consumer->account_no,
        'consume' => 10,
        'rate' => 200,
        'sc_discount' => 0,
        'ft_discount' => 0,
        'arrears' => 0,
        'installment_balance' => 0,
        'extra_materials' => 0,
        'due_date' => now()->addDays(3)->toDateString(),
    ]);

    Receivable::create([
        'consumer_id' => $consumer->id,
        'account_no' => $consumer->account_no,
        'amount' => 60,
        'exported' => true,
    ]);

    DeferredCredit::create([
        'consumer_id' => $consumer->id,
        'account_no' => $consumer->account_no,
        'amount' => 40,
        'credit_tag' => 'REG',
        'exported' => true,
    ]);

    $this->actingAs($cashier)
        ->get('/reports')
        ->assertInertia(fn ($page) => $page
            ->component('Reports/Index')
            ->where('summary.outstanding_consumers', 1)
            ->where('summary.outstanding_total', fn ($value) => (float) $value === 300.0)
            ->where('outstanding.data', fn ($rows) => count($rows) === 1
                && $rows[0]['account_no'] === $consumer->account_no
                && (float) $rows[0]['grand_total'] === 300.0
                && (float) $rows[0]['bills_total'] === 200.0
                && (float) $rows[0]['receivables_total'] === 60.0
                && (float) $rows[0]['deferred_total'] === 40.0));

    // A consumer without balances does not appear in the filtered list,
    // while the unfiltered summary total is unchanged.
    $this->actingAs($cashier)
        ->get('/reports?search='.$other->account_no)
        ->assertInertia(fn ($page) => $page
            ->where('summary.outstanding_total', fn ($value) => (float) $value === 300.0)
            ->where('outstanding.data', fn ($rows) => count($rows) === 0));
});

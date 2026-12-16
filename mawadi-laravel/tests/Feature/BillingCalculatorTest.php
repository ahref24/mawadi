<?php

use App\Exceptions\BillingRuleException;
use App\Models\Billing;
use App\Models\Consumer;
use App\Models\Tariff;
use App\Services\BillingCalculator;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->calculator = app(BillingCalculator::class);
});

function tariff(string $type, int $consume, float $rate): Tariff
{
    return Tariff::factory()->create([
        'type' => $type,
        'consume' => $consume,
        'rate' => $rate,
    ]);
}

test('residential senior discount applies up to thirty cubic meters', function () {
    tariff(Tariff::TYPE_RESIDENTIAL, 30, 300);
    $consumer = Consumer::factory()->senior()->create();

    $result = $this->calculator->calculateReading(
        consumer: $consumer,
        consume: 30,
        dueDate: CarbonImmutable::parse('2026-12-25'),
        asOf: CarbonImmutable::parse('2026-12-15'),
    );

    expect($result->rate)->toBe(300.0)
        ->and($result->scDiscount)->toBe(15.0)
        ->and($result->ftDiscount)->toBe(0.0)
        ->and($result->totalDue)->toBe(285.0)
        ->and($result->penalty)->toBe(28.5)
        ->and($result->totalAfterDue)->toBe(313.5)
        ->and($result->assessedPenalty)->toBe(0.0);
});

test('senior discount stops above thirty cubic meters', function () {
    tariff(Tariff::TYPE_RESIDENTIAL, 31, 310);
    $consumer = Consumer::factory()->senior()->create();

    $result = $this->calculator->calculateReading($consumer, 31);

    expect($result->scDiscount)->toBe(0.0)
        ->and($result->rate)->toBe(310.0);
});

test('franchise discount is two percent and senior is residential only', function () {
    tariff(Tariff::TYPE_COMMERCIAL, 40, 500);
    $consumer = Consumer::factory()->commercial()->create([
        'has_senior_discount' => true,
        'has_franchise_discount' => true,
    ]);

    $result = $this->calculator->calculateReading($consumer, 40);

    expect($result->scDiscount)->toBe(0.0)
        ->and($result->ftDiscount)->toBe(10.0)
        ->and($result->totalDue)->toBe(490.0)
        ->and($result->penalty)->toBe(49.0);
});

test('government accounts use the commercial tariff schedule', function () {
    tariff(Tariff::TYPE_COMMERCIAL, 8, 180);
    $consumer = Consumer::factory()->create([
        'consumer_type' => Consumer::TYPE_GOVERNMENT,
    ]);

    $result = $this->calculator->calculateReading($consumer, 8);

    expect($result->rate)->toBe(180.0);
});

test('missing tariff brackets block the calculation', function () {
    $consumer = Consumer::factory()->create();

    expect(fn () => $this->calculator->calculateReading($consumer, 12))
        ->toThrow(BillingRuleException::class, 'No residential tariff');
});

test('new registration manual rate overrides the tariff bracket', function () {
    tariff(Tariff::TYPE_RESIDENTIAL, 5, 100);
    $consumer = Consumer::factory()->create();

    $result = $this->calculator->calculateReading(
        consumer: $consumer,
        consume: 5,
        manualRate: 400,
        newRegister: true,
        startDay: 12,
    );

    expect($result->rate)->toBe(400.0)
        ->and($result->manualRateApplied)->toBeTrue();
});

test('new registration manual rate is required inside the exception window', function () {
    tariff(Tariff::TYPE_RESIDENTIAL, 5, 100);
    $consumer = Consumer::factory()->create();

    expect(fn () => $this->calculator->calculateReading(
        consumer: $consumer,
        consume: 5,
        newRegister: true,
        startDay: 12,
    ))->toThrow(BillingRuleException::class, 'manual rate');
});

test('penalty is assessed only after the due date', function () {
    tariff(Tariff::TYPE_RESIDENTIAL, 10, 200);
    $consumer = Consumer::factory()->create();

    $result = $this->calculator->calculateReading(
        consumer: $consumer,
        consume: 10,
        dueDate: CarbonImmutable::parse('2026-12-20'),
        asOf: CarbonImmutable::parse('2026-12-21'),
    );

    expect($result->penalty)->toBe(20.0)
        ->and($result->assessedPenalty)->toBe(20.0)
        ->and($result->totalNow)->toBe(220.0);
});

test('stored bills keep their snapshotted rate and add balances', function () {
    $existing = Billing::factory()->forCashier()->create([
        'consume' => 12,
        'rate' => 250,
        'sc_discount' => 12.5,
        'ft_discount' => 5,
        'arrears' => 40,
        'installment_balance' => 15,
        'extra_materials' => 25,
        'due_date' => '2026-12-01',
    ]);

    $result = $this->calculator->calculateStored(
        $existing,
        CarbonImmutable::parse('2026-12-15'),
    );

    expect($result->rate)->toBe(250.0)
        ->and($result->totalDue)->toBe(312.5)
        ->and($result->penalty)->toBe(23.25)
        ->and($result->totalAfterDue)->toBe(335.75)
        ->and($result->totalNow)->toBe(335.75);
});

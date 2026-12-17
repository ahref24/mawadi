<?php

use App\Models\Billing;
use App\Models\Consumer;
use App\Models\Tariff;
use App\Models\User;

function readingFixture(array $consumer = [], array $billing = []): array
{
    $consumer = Consumer::factory()->create($consumer);
    Tariff::factory()->create([
        'type' => Tariff::TYPE_RESIDENTIAL,
        'consume' => 10,
        'rate' => 220,
    ]);
    $billing = Billing::factory()->create([
        'consumer_id' => $consumer->id,
        'account_no' => $consumer->account_no,
        'prev_reading' => 100,
        'arrears' => 50,
        ...$billing,
    ]);

    return [$consumer, $billing];
}

test('administrators can capture a reading and create the next open cycle', function () {
    $admin = User::factory()->admin()->create();
    [$consumer, $billing] = readingFixture();

    $this->actingAs($admin)
        ->patch("/readings/{$billing->id}", [
            'new_reading' => 110,
            'reading_date' => '2026-12-15',
            'due_date' => '2026-12-25',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $billing->refresh();

    expect($billing->status)->toBe(Billing::STATUS_PENDING)
        ->and((float) $billing->consume)->toBe(10.0)
        ->and((float) $billing->rate)->toBe(220.0)
        ->and($billing->due_date->toDateString())->toBe('2026-12-25')
        ->and($billing->reading_entered_by)->toBe($admin->username)
        ->and($billing->reading_entered_at)->not->toBeNull();

    $next = Billing::query()
        ->where('consumer_id', $consumer->id)
        ->where('status', Billing::STATUS_OPEN)
        ->first();

    expect($next)->not->toBeNull()
        ->and((float) $next->prev_reading)->toBe(110.0)
        ->and($next->prev_reading_date->toDateString())->toBe('2026-12-15')
        ->and((float) $next->arrears)->toBe(292.0);
});

test('reading capture blocks a lower present reading', function () {
    $admin = User::factory()->admin()->create();
    [, $billing] = readingFixture();

    $this->actingAs($admin)
        ->patch("/readings/{$billing->id}", [
            'new_reading' => 99,
            'reading_date' => '2026-12-15',
        ])
        ->assertSessionHasErrors('new_reading');

    expect($billing->refresh()->status)->toBe(Billing::STATUS_OPEN);
});

test('reading capture refuses consumers with duplicate open cycles', function () {
    $admin = User::factory()->admin()->create();
    [$consumer, $billing] = readingFixture();
    Billing::factory()->create([
        'consumer_id' => $consumer->id,
        'account_no' => $consumer->account_no,
        'prev_reading' => 100,
    ]);

    $this->actingAs($admin)
        ->patch("/readings/{$billing->id}", [
            'new_reading' => 110,
            'reading_date' => '2026-12-15',
        ])
        ->assertSessionHasErrors('new_reading');

    expect($billing->refresh()->status)->toBe(Billing::STATUS_OPEN);
});

test('reading preview returns the tariff and total after due date', function () {
    $admin = User::factory()->admin()->create();
    [, $billing] = readingFixture();

    $this->actingAs($admin)
        ->postJson("/readings/{$billing->id}/preview", [
            'new_reading' => 110,
            'reading_date' => '2026-12-15',
            'due_date' => '2026-12-25',
        ])
        ->assertOk()
        ->assertJsonPath('rate', 220)
        ->assertJsonPath('total_after_due', 292);
});

test('administrators can save all entered present readings at once', function () {
    $admin = User::factory()->admin()->create();
    [$consumer, $first] = readingFixture();

    $secondConsumer = Consumer::factory()->create();
    $second = Billing::factory()->create([
        'consumer_id' => $secondConsumer->id,
        'account_no' => $secondConsumer->account_no,
        'prev_reading' => 200,
    ]);

    $thirdConsumer = Consumer::factory()->create();
    $third = Billing::factory()->create([
        'consumer_id' => $thirdConsumer->id,
        'account_no' => $thirdConsumer->account_no,
        'prev_reading' => 300,
    ]);

    // Only the first two rows have a present reading entered; the third is
    // not sent at all, mirroring the button behaviour on the page.
    $this->actingAs($admin)
        ->post('/readings/save-entered', [
            'readings' => [
                ['billing_id' => $first->id, 'new_reading' => 110, 'reading_date' => '2026-12-15', 'due_date' => '2026-12-25'],
                ['billing_id' => $second->id, 'new_reading' => 210, 'reading_date' => '2026-12-15', 'due_date' => '2026-12-25'],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Saved 2 reading(s).');

    expect($first->refresh()->status)->toBe(Billing::STATUS_PENDING)
        ->and((float) $first->consume)->toBe(10.0)
        ->and($second->refresh()->status)->toBe(Billing::STATUS_PENDING)
        ->and((float) $second->consume)->toBe(10.0)
        ->and($third->refresh()->status)->toBe(Billing::STATUS_OPEN);
});

test('saving entered readings reports failures without blocking valid rows', function () {
    $admin = User::factory()->admin()->create();
    [, $billing] = readingFixture(billing: ['prev_reading' => 100]);

    $otherConsumer = Consumer::factory()->create();
    $invalid = Billing::factory()->create([
        'consumer_id' => $otherConsumer->id,
        'account_no' => $otherConsumer->account_no,
        'prev_reading' => 500,
    ]);

    $this->actingAs($admin)
        ->post('/readings/save-entered', [
            'readings' => [
                ['billing_id' => $billing->id, 'new_reading' => 110, 'reading_date' => '2026-12-15', 'due_date' => '2026-12-25'],
                ['billing_id' => $invalid->id, 'new_reading' => 499, 'reading_date' => '2026-12-15', 'due_date' => '2026-12-25'],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($billing->refresh()->status)->toBe(Billing::STATUS_PENDING)
        ->and($invalid->refresh()->status)->toBe(Billing::STATUS_OPEN);
});

test('cashiers cannot save entered readings in bulk', function () {
    $cashier = User::factory()->cashier()->create();
    [, $billing] = readingFixture();

    $this->actingAs($cashier)
        ->post('/readings/save-entered', [
            'readings' => [
                ['billing_id' => $billing->id, 'new_reading' => 110, 'reading_date' => '2026-12-15'],
            ],
        ])
        ->assertForbidden();

    expect($billing->refresh()->status)->toBe(Billing::STATUS_OPEN);
});

test('cashiers cannot access reading entry', function () {
    $cashier = User::factory()->cashier()->create();
    [, $billing] = readingFixture();

    $this->actingAs($cashier)->get('/readings')->assertForbidden();
    $this->actingAs($cashier)
        ->patch("/readings/{$billing->id}", [
            'new_reading' => 110,
            'reading_date' => '2026-12-15',
        ])
        ->assertForbidden();
});

test('administrators can view the reading workspace', function () {
    $admin = User::factory()->admin()->create();
    readingFixture();

    $this->actingAs($admin)
        ->get('/readings')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Readings/Index')
            ->where('status', 'Y')
            ->has('billings.data', 1)
            ->has('summary'));
});

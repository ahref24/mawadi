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

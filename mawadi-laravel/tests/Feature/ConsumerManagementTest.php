<?php

use App\Models\Consumer;
use App\Models\User;

function consumerPayload(array $overrides = []): array
{
    return array_merge([
        'account_no' => '011-12-900',
        'name' => 'DELA CRUZ, Juan',
        'consumer_type' => Consumer::TYPE_RESIDENTIAL,
        'location' => 'Brgy. Sinagtala',
        'contacts' => '09171234567',
        'reader_id' => 'zone1',
        'meter_id' => 'MTR-900',
        'payment_mode' => 'Cash',
        'is_registered' => true,
        'has_senior_discount' => false,
        'has_franchise_discount' => false,
        'is_active' => true,
    ], $overrides);
}

test('administrators can list and search consumers', function () {
    $admin = User::factory()->admin()->create();

    Consumer::factory()->create(['name' => 'Zebra Unique', 'account_no' => 'ZEBRA-001']);
    Consumer::factory()->count(4)->create();

    $this->actingAs($admin)
        ->get('/consumers')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Consumers/Index')
            ->has('consumers.data', 5)
            ->where('filters.search', ''));

    $this->actingAs($admin)
        ->get('/consumers?search=Zebra')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('consumers.data', 1)
            ->where('consumers.data.0.account_no', 'ZEBRA-001'));

    $this->actingAs($admin)
        ->get('/consumers?type=Commercial')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('consumers.data', 0));
});

test('administrators can create a consumer', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->post('/consumers', consumerPayload());

    $consumer = Consumer::query()->where('account_no', '011-12-900')->first();

    expect($consumer)->not->toBeNull();

    $response->assertRedirect(route('consumers.show', $consumer));

    expect($consumer->reader_id)->toBe('ZONE1')
        ->and($consumer->is_active)->toBeTrue()
        ->and($consumer->has_senior_discount)->toBeFalse();
});

test('consumer account numbers must be unique', function () {
    $admin = User::factory()->admin()->create();
    Consumer::factory()->create(['account_no' => '011-12-900']);

    $this->actingAs($admin)
        ->post('/consumers', consumerPayload())
        ->assertSessionHasErrors('account_no');
});

test('administrators can update a consumer', function () {
    $admin = User::factory()->admin()->create();
    $consumer = Consumer::factory()->create();

    $this->actingAs($admin)
        ->patch("/consumers/{$consumer->id}", consumerPayload([
            'account_no' => $consumer->account_no,
            'name' => 'Updated Name',
            'has_senior_discount' => true,
        ]))
        ->assertRedirect(route('consumers.show', $consumer));

    expect($consumer->refresh()->name)->toBe('Updated Name')
        ->and($consumer->has_senior_discount)->toBeTrue();
});

test('administrators can deactivate and reactivate a consumer', function () {
    $admin = User::factory()->admin()->create();
    $consumer = Consumer::factory()->create(['is_active' => true]);

    $this->actingAs($admin)
        ->patch("/consumers/{$consumer->id}/toggle")
        ->assertRedirect();

    expect($consumer->refresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->patch("/consumers/{$consumer->id}/toggle")
        ->assertRedirect();

    expect($consumer->refresh()->is_active)->toBeTrue();
});

test('consumer detail page exposes billing and payment totals', function () {
    $admin = User::factory()->admin()->create();
    $consumer = Consumer::factory()->create();

    $this->actingAs($admin)
        ->get("/consumers/{$consumer->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Consumers/Show')
            ->where('consumer.account_no', $consumer->account_no)
            ->has('stats')
            ->has('billings')
            ->has('payments'));
});

test('cashiers can view consumers but cannot mutate them', function () {
    $cashier = User::factory()->cashier()->create();
    $consumer = Consumer::factory()->create();

    $this->actingAs($cashier)->get('/consumers')->assertOk();
    $this->actingAs($cashier)->get("/consumers/{$consumer->id}")->assertOk();
    $this->actingAs($cashier)->get('/consumers/create')->assertForbidden();
    $this->actingAs($cashier)->post('/consumers', consumerPayload())->assertForbidden();
    $this->actingAs($cashier)
        ->patch("/consumers/{$consumer->id}", consumerPayload(['account_no' => $consumer->account_no]))
        ->assertForbidden();
    $this->actingAs($cashier)
        ->patch("/consumers/{$consumer->id}/toggle")
        ->assertForbidden();
});

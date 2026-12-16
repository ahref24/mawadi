<?php

use App\Models\Tariff;
use App\Models\User;

test('all staff can browse tariffs', function () {
    $cashier = User::factory()->cashier()->create();
    Tariff::factory()->count(3)->create();
    Tariff::factory()->commercial()->count(2)->create();

    $this->actingAs($cashier)
        ->get('/tariffs')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Tariffs/Index')
            ->where('type', Tariff::TYPE_RESIDENTIAL)
            ->has('tariffs.data', 3));

    $this->actingAs($cashier)
        ->get('/tariffs?type=commercial')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('type', Tariff::TYPE_COMMERCIAL)
            ->has('tariffs.data', 2));
});

test('administrators can add a tariff bracket', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post('/tariffs', [
            'type' => Tariff::TYPE_RESIDENTIAL,
            'consume' => 35,
            'bracket' => 4,
            'rate' => 425.75,
            'is_shown' => true,
        ])
        ->assertRedirect(route('tariffs.index', ['type' => Tariff::TYPE_RESIDENTIAL]));

    $this->assertDatabaseHas('tariffs', [
        'type' => Tariff::TYPE_RESIDENTIAL,
        'consume' => 35,
        'rate' => 425.75,
    ]);
});

test('tariff consume must be unique per type', function () {
    $admin = User::factory()->admin()->create();
    Tariff::factory()->create(['type' => Tariff::TYPE_RESIDENTIAL, 'consume' => 35]);

    $this->actingAs($admin)
        ->post('/tariffs', [
            'type' => Tariff::TYPE_RESIDENTIAL,
            'consume' => 35,
            'rate' => 100,
            'is_shown' => true,
        ])
        ->assertSessionHasErrors('consume');
});

test('administrators can update a tariff rate', function () {
    $admin = User::factory()->admin()->create();
    $tariff = Tariff::factory()->create(['consume' => 12, 'rate' => 100]);

    $this->actingAs($admin)
        ->patch("/tariffs/{$tariff->id}", [
            'type' => $tariff->type,
            'consume' => $tariff->consume,
            'bracket' => 2,
            'rate' => 250.5,
            'is_shown' => false,
        ])
        ->assertRedirect();

    expect((float) $tariff->refresh()->rate)->toBe(250.5)
        ->and($tariff->is_shown)->toBeFalse();
});

test('administrators can delete a tariff bracket', function () {
    $admin = User::factory()->admin()->create();
    $tariff = Tariff::factory()->create();

    $this->actingAs($admin)
        ->delete("/tariffs/{$tariff->id}")
        ->assertRedirect(route('tariffs.index', ['type' => $tariff->type]));

    $this->assertDatabaseMissing('tariffs', ['id' => $tariff->id]);
});

test('cashiers cannot mutate tariffs', function () {
    $cashier = User::factory()->cashier()->create();
    $tariff = Tariff::factory()->create();

    $this->actingAs($cashier)
        ->post('/tariffs', [
            'type' => Tariff::TYPE_RESIDENTIAL,
            'consume' => 99,
            'rate' => 100,
            'is_shown' => true,
        ])
        ->assertForbidden();

    $this->actingAs($cashier)
        ->patch("/tariffs/{$tariff->id}", [
            'type' => $tariff->type,
            'consume' => $tariff->consume,
            'rate' => 1,
            'is_shown' => true,
        ])
        ->assertForbidden();

    $this->actingAs($cashier)
        ->delete("/tariffs/{$tariff->id}")
        ->assertForbidden();
});

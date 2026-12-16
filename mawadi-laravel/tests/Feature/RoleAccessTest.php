<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('administrators can access admin-only routes', function () {
    Route::middleware(['web', 'auth', 'role:AD'])->get('/test/admin-only', fn () => 'ok');

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/test/admin-only')
        ->assertOk()
        ->assertSee('ok');
});

test('cashiers are forbidden from admin-only routes', function () {
    Route::middleware(['web', 'auth', 'role:AD'])->get('/test/admin-only', fn () => 'ok');

    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)
        ->get('/test/admin-only')
        ->assertForbidden();
});

test('guests are redirected away from admin-only routes', function () {
    Route::middleware(['web', 'auth', 'role:AD'])->get('/test/admin-only', fn () => 'ok');

    $this->get('/test/admin-only')->assertRedirect('/login');
});

test('dashboard renders for authenticated staff', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Dashboard'));
});

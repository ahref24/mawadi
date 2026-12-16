<?php

use App\Models\User;

test('guests are redirected from the root url to login', function () {
    $this->get('/')->assertRedirect('/login');
});

test('authenticated staff are redirected from the root url to the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/')->assertRedirect('/dashboard');
});

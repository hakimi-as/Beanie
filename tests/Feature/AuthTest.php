<?php

use App\Models\User;

it('profile page requires authentication', function () {
    $this->get(route('profile'))
        ->assertRedirect(route('login'));
});

it('authenticated user can view their profile', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile'))
        ->assertStatus(200)
        ->assertSee($user->name);
});

it('order status page requires authentication', function () {
    $this->get(route('order.status'))
        ->assertRedirect(route('login'));
});

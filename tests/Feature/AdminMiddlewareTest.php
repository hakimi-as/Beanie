<?php

use App\Models\User;

it('redirects unauthenticated requests to login', function () {
    $this->get('/admin')->assertRedirect('/login');
});

it('redirects authenticated non-admin users to welcome', function () {
    $user = User::factory()->create(['is_admin' => false]);
    $this->actingAs($user)->get('/admin')->assertRedirect('/welcome');
});

it('allows admin users to access the dashboard', function () {
    $user = User::factory()->create(['is_admin' => true]);
    $this->actingAs($user)->get('/admin')->assertStatus(200);
});

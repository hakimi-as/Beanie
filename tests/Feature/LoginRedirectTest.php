<?php

use App\Models\User;

it('admin login redirects to /admin', function () {
    $admin = User::factory()->create(['is_admin' => true, 'password' => bcrypt('password')]);

    $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect('/admin');
});

it('regular user login redirects to dashboard', function () {
    $user = User::factory()->create(['is_admin' => false, 'password' => bcrypt('password')]);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/dashboard');
});

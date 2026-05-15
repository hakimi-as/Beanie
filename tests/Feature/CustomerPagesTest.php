<?php

use App\Models\Product;
use App\Models\User;

it('landing page loads successfully', function () {
    $this->get('/')->assertStatus(200);
});

it('landing page passes featured products to view', function () {
    Product::factory()->count(5)->create(['quantity' => 10]);

    $this->get('/')
        ->assertStatus(200)
        ->assertViewHas('featured');
});

it('menu page loads and displays products', function () {
    Product::factory()->count(3)->create();

    $this->get('/menus')
        ->assertStatus(200)
        ->assertViewHas('menuItems');
});

it('checkout redirects unauthenticated users to login', function () {
    $this->get('/checkout')->assertRedirect('/login');
});

it('checkout page loads for authenticated users', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/checkout')->assertStatus(200);
});

it('order status redirects unauthenticated users to login', function () {
    $this->get('/order/status')->assertRedirect('/login');
});

it('order status page loads for authenticated users', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/order/status')->assertStatus(200);
});

it('login page loads successfully', function () {
    $this->get('/login')->assertStatus(200);
});

it('register page loads successfully', function () {
    $this->get('/register')->assertStatus(200);
});

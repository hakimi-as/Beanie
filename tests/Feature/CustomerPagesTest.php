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

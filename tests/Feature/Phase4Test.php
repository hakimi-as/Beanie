<?php

use App\Models\Product;

it('menu page shows products with category data attributes', function () {
    Product::factory()->create(['category' => 'hot']);
    Product::factory()->create(['category' => 'cold']);

    $this->get('/menus')
        ->assertStatus(200)
        ->assertSee('data-category="hot"', false)
        ->assertSee('data-category="cold"', false);
});

it('menu page has a search input', function () {
    $this->get('/menus')->assertStatus(200)->assertSee('menu-search');
});

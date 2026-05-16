<?php

use App\Models\Product;

it('menu page displays product names from the database', function () {
    Product::factory()->create(['name' => 'Dragon Latte', 'quantity' => 5]);
    Product::factory()->create(['name' => 'Moonshine Cold Brew', 'quantity' => 5]);

    $this->get('/menus')
        ->assertStatus(200)
        ->assertSee('Dragon Latte')
        ->assertSee('Moonshine Cold Brew');
});

it('menu page shows sold-out label for out-of-stock products', function () {
    Product::factory()->create(['name' => 'Empty Cup', 'quantity' => 0]);

    $this->get('/menus')
        ->assertStatus(200)
        ->assertSee('Sold Out');
});

it('menu page shows low stock label for products with fewer than 5 items', function () {
    Product::factory()->create(['name' => 'Rare Brew', 'quantity' => 3]);

    $this->get('/menus')
        ->assertStatus(200)
        ->assertSee('Only 3 left');
});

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

it('landing page view contains special key', function () {
    $this->get('/')->assertViewHas('special');
});

it('landing page special is null when no product is marked', function () {
    $this->get('/')->assertViewHas('special', null);
});

it('landing page special contains the marked product', function () {
    $product = Product::factory()->create(['is_special' => true, 'name' => 'Magic Brew']);
    $this->get('/')
        ->assertViewHas('special', fn ($s) => $s?->name === 'Magic Brew');
});

it('non-COD payment always redirects to order success', function () {
    $user    = \App\Models\User::factory()->create();
    $product = \App\Models\Product::factory()->create(['price' => 10.00, 'quantity' => 10]);

    $this->actingAs($user)
        ->post('/orders', [
            'name'           => $user->name,
            'email'          => $user->email,
            'cart'           => json_encode([$product->id => 1]),
            'payment_method' => 'online_transfer',
        ])
        ->assertRedirect(route('order.success'))
        ->assertSessionHas('message', 'Payment received. Your order is confirmed.');
});

it('COD payment gets order placed flash message', function () {
    $user    = \App\Models\User::factory()->create();
    $product = \App\Models\Product::factory()->create(['price' => 10.00, 'quantity' => 10]);

    $this->actingAs($user)
        ->post('/orders', [
            'name'           => $user->name,
            'email'          => $user->email,
            'cart'           => json_encode([$product->id => 1]),
            'payment_method' => 'cod',
        ])
        ->assertRedirect(route('order.success'))
        ->assertSessionHas('message', 'Order placed! We\'ll prepare your order.');
});

<?php

use App\Models\Product;
use App\Models\User;

it('rejects an order when a product has zero stock', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['quantity' => 0, 'price' => 8.50]);

    $this->actingAs($user)
        ->post('/orders', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'cart' => json_encode([$product->id => 1]),
            'payment_method' => 'cod',
        ])
        ->assertSessionHasErrors('stock');
});

it('rejects an order when requested quantity exceeds stock', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['quantity' => 2, 'price' => 8.50]);

    $this->actingAs($user)
        ->post('/orders', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'cart' => json_encode([$product->id => 5]),
            'payment_method' => 'cod',
        ])
        ->assertSessionHasErrors('stock');
});

it('accepts an order when stock is sufficient', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['quantity' => 10, 'price' => 8.50]);

    $this->actingAs($user)
        ->post('/orders', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'cart' => json_encode([$product->id => 2]),
            'payment_method' => 'cod',
        ])
        ->assertRedirect(route('order.success'));

    expect($product->fresh()->quantity)->toBe(8);
});

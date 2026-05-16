<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\User;

it('authenticated user can place a valid order and stock is decremented', function () {
    $user    = User::factory()->create();
    $product = Product::factory()->create(['price' => 12.00, 'quantity' => 8]);

    $this->actingAs($user)
        ->post('/orders', [
            'name'           => $user->name,
            'email'          => $user->email,
            'cart'           => json_encode([$product->id => 3]),
            'payment_method' => 'cod',
        ])
        ->assertRedirect(route('order.success'));

    expect($product->fresh()->quantity)->toBe(5);
    expect(Order::where('user_id', $user->id)->count())->toBe(1);
});

it('order total is calculated correctly from cart items', function () {
    $user    = User::factory()->create();
    $product = Product::factory()->create(['price' => 9.50, 'quantity' => 20]);

    $this->actingAs($user)
        ->post('/orders', [
            'name'           => $user->name,
            'email'          => $user->email,
            'cart'           => json_encode([$product->id => 2]),
            'payment_method' => 'cod',
        ])
        ->assertRedirect(route('order.success'));

    $order = Order::where('user_id', $user->id)->first();
    expect((float) $order->total)->toBe(19.0);
});

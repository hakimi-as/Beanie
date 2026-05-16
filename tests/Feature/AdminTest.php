<?php

use App\Models\Order;
use App\Models\User;

it('admin can update an order status', function () {
    $admin = adminUser();
    $order = Order::factory()->create(['status' => 'pending']);

    $this->actingAs($admin)
        ->put(route('admin.orders.updateStatus', $order->id), ['status' => 'completed'])
        ->assertRedirect(route('admin.orders.index'));

    expect($order->fresh()->status)->toBe('completed');
});

it('non-admin cannot update order status', function () {
    $user  = User::factory()->create();
    $order = Order::factory()->create(['status' => 'pending']);

    $this->actingAs($user)
        ->put(route('admin.orders.updateStatus', $order->id), ['status' => 'completed'])
        ->assertRedirect(route('welcome'));
});

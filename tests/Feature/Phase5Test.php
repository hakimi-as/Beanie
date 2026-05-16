<?php

use App\Models\Product;
use App\Models\User;

it('product store rejects missing name', function () {
    $this->actingAs(adminUser())
        ->post(route('admin.products.store'), [
            'desc'     => 'A drink',
            'price'    => 8.00,
            'quantity' => 10,
            'category' => 'hot',
        ])
        ->assertSessionHasErrors('name');
});

it('product store rejects invalid category', function () {
    $this->actingAs(adminUser())
        ->post(route('admin.products.store'), [
            'name'     => 'Test Drink',
            'price'    => 8.00,
            'quantity' => 10,
            'category' => 'invalid_category',
        ])
        ->assertSessionHasErrors('category');
});

it('order store rejects missing cart', function () {
    $user = User::factory()->create();
    $this->actingAs($user)
        ->post('/orders', [
            'name'           => $user->name,
            'email'          => $user->email,
            'payment_method' => 'cod',
        ])
        ->assertSessionHasErrors('cart');
});

it('admin products index shows pagination when there are more than 15 products', function () {
    \App\Models\Product::factory()->count(16)->create();

    $this->actingAs(adminUser())
        ->get(route('admin.products.index'))
        ->assertStatus(200)
        ->assertSee('aria-label="Pagination Navigation"', false);
});

it('unknown route returns 404 with custom message', function () {
    $this->get('/this-route-definitely-does-not-exist-abc123')
        ->assertStatus(404)
        ->assertSee('Lost in the coffee aisle');
});

it('product imgUrl returns asset path for seeded images', function () {
    $product = \App\Models\Product::factory()->create(['img' => 'images/americano.jpg']);
    expect($product->imgUrl())->toContain('images/americano.jpg');
});

it('product imgUrl returns storage path for uploaded images', function () {
    $product = \App\Models\Product::factory()->create(['img' => 'products/some-upload.jpg']);
    expect($product->imgUrl())->toContain('storage/products/some-upload.jpg');
});

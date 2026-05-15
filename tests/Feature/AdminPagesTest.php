<?php

it('admin dashboard loads for admin users', function () {
    $this->actingAs(adminUser())->get('/admin')->assertStatus(200);
});

it('admin products page loads', function () {
    $this->actingAs(adminUser())->get('/admin/products')->assertStatus(200);
});

it('admin orders page loads', function () {
    $this->actingAs(adminUser())->get('/admin/orders')->assertStatus(200);
});

it('admin users page loads', function () {
    $this->actingAs(adminUser())->get('/admin/users')->assertStatus(200);
});

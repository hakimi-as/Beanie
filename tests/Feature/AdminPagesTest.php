<?php

it('admin dashboard loads for admin users', function () {
    $this->actingAs(adminUser())->get('/admin')->assertStatus(200);
});

it('admin products page loads', function () {
    $this->actingAs(adminUser())->get('/admin/products')->assertStatus(200);
});

<?php

it('admin dashboard loads for admin users', function () {
    $this->actingAs(adminUser())->get('/admin')->assertStatus(200);
});

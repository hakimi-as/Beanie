<?php

use App\Models\User;

function adminUser(): User
{
    $user = User::factory()->create();
    $user->is_admin = true;
    $user->save();
    return $user;
}

it('admin dashboard loads for admin users', function () {
    $this->actingAs(adminUser())->get('/admin')->assertStatus(200);
});

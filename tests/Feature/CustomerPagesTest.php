<?php

use App\Models\Product;
use App\Models\User;

it('landing page loads successfully', function () {
    $this->get('/')->assertStatus(200);
});

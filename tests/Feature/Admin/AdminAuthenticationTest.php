<?php

use App\Models\User;

test('web admin endpoints are not exposed in api only mode', function () {
    User::factory()->admin()->create();

    $this->get('/admin/login')->assertNotFound();
    $this->get('/admin/products')->assertNotFound();
    $this->post('/admin/login', [
        'email' => 'admin@example.com',
        'password' => 'password',
    ])->assertNotFound();
});

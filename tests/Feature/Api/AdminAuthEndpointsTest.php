<?php

use App\Models\User;

test('admin register endpoint is not exposed', function () {
    $this->postJson('/api/v1/yonetim/kayit', [
        'name' => 'Admin User',
        'email' => 'admin@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertNotFound();
});

test('admin can login and receive a bearer token', function () {
    User::factory()->admin()->create([
        'email' => 'admin@example.com',
        'password' => 'password',
    ]);

    $this->postJson('/api/v1/yonetim/giris', [
        'email' => 'admin@example.com',
        'password' => 'password',
        'token_name' => 'nextjs-dashboard',
    ])
        ->assertSuccessful()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.email', 'admin@example.com')
        ->assertJsonPath('user.is_admin', true);
});

test('non admin users cannot login from the admin auth endpoint', function () {
    User::factory()->create([
        'email' => 'user@example.com',
        'password' => 'password',
    ]);

    $this->postJson('/api/v1/yonetim/giris', [
        'email' => 'user@example.com',
        'password' => 'password',
    ])->assertUnauthorized();
});

test('authenticated admin can fetch profile and logout', function () {
    $admin = User::factory()->admin()->create([
        'email' => 'admin@example.com',
    ]);

    $loginResponse = $this->postJson('/api/v1/yonetim/giris', [
        'email' => 'admin@example.com',
        'password' => 'password',
    ])->assertSuccessful();

    $token = $loginResponse->json('token');

    $this->withToken($token)
        ->getJson('/api/v1/yonetim/ben')
        ->assertSuccessful()
        ->assertJsonPath('user.email', $admin->email);

    $this->withToken($token)
        ->postJson('/api/v1/yonetim/cikis')
        ->assertSuccessful()
        ->assertJsonPath('message', 'Cikis yapildi.');

    $this->withToken($token)
        ->getJson('/api/v1/yonetim/ben')
        ->assertUnauthorized();
});

test('admin login endpoint is rate limited', function () {
    User::factory()->admin()->create([
        'email' => 'admin@example.com',
        'password' => 'password',
    ]);

    foreach (range(1, 5) as $_) {
        $this->postJson('/api/v1/yonetim/giris', [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ])->assertUnauthorized();
    }

    $this->postJson('/api/v1/yonetim/giris', [
        'email' => 'admin@example.com',
        'password' => 'wrong-password',
    ])->assertTooManyRequests();
});

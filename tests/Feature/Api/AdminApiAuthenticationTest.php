<?php

use App\Models\User;

test('admin api requires a valid bearer token', function () {
    $admin = User::factory()->admin()->create();
    $plainTextToken = 'test-admin-token';

    $admin->apiTokens()->create([
        'name' => 'test',
        'token_hash' => hash('sha256', $plainTextToken),
        'expires_at' => now()->addDay(),
    ]);

    $this->getJson('/api/v1/yonetim/urun-tipleri')->assertUnauthorized();

    $this->withToken($plainTextToken)
        ->getJson('/api/v1/yonetim/urun-tipleri')
        ->assertSuccessful();
});

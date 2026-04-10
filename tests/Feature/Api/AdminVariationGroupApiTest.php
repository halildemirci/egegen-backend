<?php

use App\Models\User;
use App\Models\VariationGroup;
use App\Models\VariationGroupValue;

function variationGroupHeaders(): array
{
    $admin = User::factory()->admin()->create();
    $plainTextToken = 'variation-group-token';

    $admin->apiTokens()->create([
        'name' => 'test',
        'token_hash' => hash('sha256', $plainTextToken),
        'expires_at' => now()->addDay(),
    ]);

    return ['Authorization' => "Bearer {$plainTextToken}"];
}

test('admin can list variation groups from the frontend endpoint', function () {
    $group = VariationGroup::factory()->create([
        'name' => 'Renk',
        'code' => 'renk',
        'sort_order' => 0,
    ]);

    VariationGroupValue::factory()->for($group, 'group')->create([
        'label' => 'Kirmizi',
        'value' => 'kirmizi',
        'sort_order' => 0,
    ]);

    $this->withHeaders(variationGroupHeaders())
        ->getJson('/api/v1/yonetim/varyasyon-gruplari')
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.0.name', 'Renk')
        ->assertJsonPath('data.0.code', 'renk')
        ->assertJsonPath('data.0.values.0.value', 'kirmizi');
});

test('admin can create update and delete variation groups', function () {
    $headers = variationGroupHeaders();

    $createResponse = $this->withHeaders($headers)
        ->postJson('/api/v1/yonetim/varyasyon-gruplari', [
            'name' => 'Renk',
            'code' => 'renk',
            'sortOrder' => 0,
            'values' => [
                ['label' => 'Kirmizi', 'value' => 'kirmizi', 'sortOrder' => 0],
                ['label' => 'Mavi', 'value' => 'mavi', 'sortOrder' => 1],
            ],
        ])
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.0.name', 'Renk');

    $groupId = $createResponse->json('data.0.id');

    $this->withHeaders($headers)
        ->putJson("/api/v1/yonetim/varyasyon-gruplari/{$groupId}", [
            'name' => 'Beden',
            'code' => 'beden',
            'sortOrder' => 1,
            'values' => [
                ['label' => 'Small', 'value' => 's', 'sortOrder' => 0],
                ['label' => 'Medium', 'value' => 'm', 'sortOrder' => 1],
            ],
        ])
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.0.name', 'Beden')
        ->assertJsonPath('data.0.values.1.value', 'm');

    $this->withHeaders($headers)
        ->deleteJson("/api/v1/yonetim/varyasyon-gruplari/{$groupId}")
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonCount(0, 'data');
});

test('variation groups endpoint requires an admin token', function () {
    $this->getJson('/api/v1/yonetim/varyasyon-gruplari')->assertUnauthorized();
});

test('variation groups reject duplicate values inside a group', function () {
    $this->withHeaders(variationGroupHeaders())
        ->postJson('/api/v1/yonetim/varyasyon-gruplari', [
            'name' => 'Renk',
            'code' => 'renk',
            'sortOrder' => 0,
            'values' => [
                ['label' => 'Kirmizi', 'value' => 'kirmizi', 'sortOrder' => 0],
                ['label' => 'Kirmizi 2', 'value' => 'kirmizi', 'sortOrder' => 1],
            ],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['values']);
});

test('variation groups index cache is cleared after mutations', function () {
    config(['cache.default' => 'array']);

    $headers = variationGroupHeaders();

    $group = VariationGroup::factory()->create([
        'name' => 'Renk',
        'code' => 'renk',
    ]);

    VariationGroupValue::factory()->for($group, 'group')->create([
        'label' => 'Kirmizi',
        'value' => 'kirmizi',
    ]);

    $this->withHeaders($headers)
        ->getJson('/api/v1/yonetim/varyasyon-gruplari')
        ->assertSuccessful()
        ->assertJsonPath('data.0.name', 'Renk');

    $this->withHeaders($headers)
        ->putJson("/api/v1/yonetim/varyasyon-gruplari/{$group->id}", [
            'name' => 'Beden',
            'code' => 'beden',
            'sortOrder' => 0,
            'values' => [
                ['label' => 'Medium', 'value' => 'm', 'sortOrder' => 0],
            ],
        ])
        ->assertSuccessful();

    $this->withHeaders($headers)
        ->getJson('/api/v1/yonetim/varyasyon-gruplari')
        ->assertSuccessful()
        ->assertJsonPath('data.0.name', 'Beden');
});

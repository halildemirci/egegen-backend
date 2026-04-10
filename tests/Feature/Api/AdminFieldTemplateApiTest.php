<?php

use App\Models\FieldTemplate;
use App\Models\User;

function fieldTemplateHeaders(): array
{
    $admin = User::factory()->admin()->create();
    $plainTextToken = 'field-template-token';

    $admin->apiTokens()->create([
        'name' => 'field-templates',
        'token_hash' => hash('sha256', $plainTextToken),
        'expires_at' => now()->addDay(),
    ]);

    return ['Authorization' => "Bearer {$plainTextToken}"];
}

test('admin can list create update and delete field templates', function () {
    $headers = fieldTemplateHeaders();

    $createResponse = $this->withHeaders($headers)
        ->postJson('/api/v1/yonetim/alan-sablonlari', [
            'key' => 'material',
            'label' => 'Material',
            'field_type' => 'input',
            'is_required' => true,
            'sort_order' => 0,
            'is_active' => true,
        ])
        ->assertCreated()
        ->assertJsonPath('key', 'material')
        ->assertJsonPath('type', 'input');

    $templateId = $createResponse->json('id');

    $this->withHeaders($headers)
        ->putJson("/api/v1/yonetim/alan-sablonlari/{$templateId}", [
            'key' => 'beden',
            'label' => 'Beden',
            'field_type' => 'select',
            'options' => ['s', 'm', 'l'],
            'is_required' => true,
            'sort_order' => 1,
            'is_active' => true,
        ])
        ->assertSuccessful()
        ->assertJsonPath('key', 'beden')
        ->assertJsonPath('options.1', 'm');

    $this->withHeaders($headers)
        ->getJson('/api/v1/yonetim/alan-sablonlari')
        ->assertSuccessful()
        ->assertJsonPath('0.key', 'beden');

    $this->withHeaders($headers)
        ->deleteJson("/api/v1/yonetim/alan-sablonlari/{$templateId}")
        ->assertNoContent();

    expect(FieldTemplate::query()->count())->toBe(0);
});

test('field templates require options for select checkbox and radio types', function () {
    $this->withHeaders(fieldTemplateHeaders())
        ->postJson('/api/v1/yonetim/alan-sablonlari', [
            'key' => 'renk',
            'label' => 'Renk',
            'field_type' => 'select',
            'is_required' => false,
            'sort_order' => 0,
            'is_active' => true,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['options']);
});

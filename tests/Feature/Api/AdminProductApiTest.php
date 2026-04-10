<?php

use App\Models\FieldTemplate;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\User;

function adminTokenHeaders(): array
{
    $admin = User::factory()->admin()->create();
    $plainTextToken = 'api-token-value';

    $admin->apiTokens()->create([
        'name' => 'test',
        'token_hash' => hash('sha256', $plainTextToken),
        'expires_at' => now()->addDay(),
    ]);

    return ['Authorization' => "Bearer {$plainTextToken}"];
}

test('admin api can create a product with variations', function () {
    $headers = adminTokenHeaders();
    $productType = ProductType::factory()->create();
    $fieldTemplate = FieldTemplate::factory()->create([
        'key' => 'material',
        'label' => 'Material',
        'field_type' => 'input',
        'is_required' => true,
        'sort_order' => 0,
    ]);

    $payload = [
        'product_type_id' => $productType->id,
        'name' => 'API Hoodie',
        'slug' => 'api-hoodie',
        'sku' => 'API-HOODIE',
        'base_price' => 149.90,
        'base_stock' => 10,
        'status' => 'active',
        'field_values' => [
            $fieldTemplate->id => 'Cotton',
        ],
        'option_groups' => [
            [
                'name' => 'Size',
                'code' => 'size',
                'sort_order' => 0,
                'values' => [
                    ['label' => 'Medium', 'value' => 'm', 'sort_order' => 0],
                    ['label' => 'Large', 'value' => 'l', 'sort_order' => 1],
                ],
            ],
        ],
        'variations' => [
            [
                'sku' => 'API-HOODIE-M',
                'price' => 159.90,
                'stock' => 5,
                'is_active' => true,
                'combination' => [
                    ['group_code' => 'size', 'value' => 'm'],
                ],
            ],
        ],
    ];

    $this->withHeaders($headers)
        ->postJson('/api/v1/yonetim/urunler', $payload)
        ->assertCreated()
        ->assertJsonPath('slug', 'api-hoodie')
        ->assertJsonPath('fields.0.key', 'material')
        ->assertJsonPath('fields.0.value', 'Cotton')
        ->assertJsonPath('variations.0.combination.size.value', 'm');

    expect(Product::query()->where('slug', 'api-hoodie')->exists())->toBeTrue();
});

test('admin api rejects duplicate variation combinations', function () {
    $headers = adminTokenHeaders();
    $productType = ProductType::factory()->create();
    $fieldTemplate = FieldTemplate::factory()->create([
        'key' => 'material',
        'label' => 'Material',
        'field_type' => 'input',
        'is_required' => true,
    ]);

    $payload = [
        'product_type_id' => $productType->id,
        'name' => 'Broken Product',
        'slug' => 'broken-product',
        'base_price' => 10,
        'base_stock' => 5,
        'status' => 'active',
        'field_values' => [
            $fieldTemplate->id => 'Cotton',
        ],
        'option_groups' => [
            [
                'name' => 'Size',
                'code' => 'size',
                'sort_order' => 0,
                'values' => [
                    ['label' => 'Medium', 'value' => 'm', 'sort_order' => 0],
                ],
            ],
        ],
        'variations' => [
            [
                'sku' => 'BROKEN-M-1',
                'price' => 10,
                'stock' => 1,
                'is_active' => true,
                'combination' => [
                    ['group_code' => 'size', 'value' => 'm'],
                ],
            ],
            [
                'sku' => 'BROKEN-M-2',
                'price' => 12,
                'stock' => 1,
                'is_active' => true,
                'combination' => [
                    ['group_code' => 'size', 'value' => 'm'],
                ],
            ],
        ],
    ];

    $this->withHeaders($headers)
        ->postJson('/api/v1/yonetim/urunler', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['variations']);
});

test('admin api validates required dynamic fields', function () {
    $headers = adminTokenHeaders();
    $productType = ProductType::factory()->create();
    $fieldTemplate = FieldTemplate::factory()->create([
        'key' => 'material',
        'label' => 'Material',
        'field_type' => 'input',
        'is_required' => true,
    ]);

    $this->withHeaders($headers)
        ->postJson('/api/v1/yonetim/urunler', [
            'product_type_id' => $productType->id,
            'name' => 'No Field Product',
            'slug' => 'no-field-product',
            'base_price' => 10,
            'base_stock' => 5,
            'status' => 'active',
            'field_values' => [
                $fieldTemplate->id => '',
            ],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(["field_values.{$fieldTemplate->id}"]);
});

test('admin api returns and updates product specific fields on edit payloads', function () {
    $headers = adminTokenHeaders();
    $productType = ProductType::factory()->create();
    $fieldTemplate = FieldTemplate::factory()->create([
        'key' => 'material',
        'label' => 'Material',
        'field_type' => 'input',
        'is_required' => true,
        'sort_order' => 0,
    ]);

    $storeResponse = $this->withHeaders($headers)
        ->postJson('/api/v1/yonetim/urunler', [
            'product_type_id' => $productType->id,
            'name' => 'Custom Field Product',
            'slug' => 'custom-field-product',
            'base_price' => 79.90,
            'base_stock' => 8,
            'status' => 'active',
            'field_values' => [
                $fieldTemplate->id => 'Cotton',
            ],
            'product_specific_fields' => [
                [
                    'key' => 'fit_note',
                    'label' => 'Fit Note',
                    'field_type' => 'input',
                    'is_required' => true,
                    'is_interactive' => true,
                    'sort_order' => 1,
                    'value' => 'Oversize kalip',
                ],
            ],
        ])
        ->assertCreated()
        ->assertJsonPath('fields.0.scope', 'global')
        ->assertJsonPath('fields.1.scope', 'product')
        ->assertJsonPath('fields.1.key', 'fit_note')
        ->assertJsonPath('fields.1.is_interactive', true)
        ->assertJsonPath('fields.1.value', 'Oversize kalip');

    $productId = $storeResponse->json('id');
    $productSpecificField = collect($storeResponse->json('fields'))
        ->firstWhere('scope', 'product');

    expect($productSpecificField)->not->toBeNull();

    $this->withHeaders($headers)
        ->getJson("/api/v1/yonetim/urunler/{$productId}")
        ->assertSuccessful()
        ->assertJsonPath('fields.1.scope', 'product')
        ->assertJsonPath('fields.1.key', 'fit_note')
        ->assertJsonPath('fields.1.is_interactive', true)
        ->assertJsonPath('fields.1.value', 'Oversize kalip');

    $this->withHeaders($headers)
        ->putJson("/api/v1/yonetim/urunler/{$productId}", [
            'product_type_id' => $productType->id,
            'name' => 'Custom Field Product',
            'slug' => 'custom-field-product',
            'base_price' => 79.90,
            'base_stock' => 8,
            'status' => 'active',
            'field_values' => [
                $fieldTemplate->id => 'Cotton',
            ],
            'product_specific_fields' => [
                [
                    'id' => $productSpecificField['template_id'],
                    'key' => 'fit_note',
                    'label' => 'Fit Note',
                    'field_type' => 'input',
                    'is_required' => true,
                    'is_interactive' => false,
                    'sort_order' => 1,
                    'value' => 'Dar kalip',
                ],
            ],
        ])
        ->assertSuccessful()
        ->assertJsonPath('fields.1.scope', 'product')
        ->assertJsonPath('fields.1.is_interactive', false)
        ->assertJsonPath('fields.1.value', 'Dar kalip');
});

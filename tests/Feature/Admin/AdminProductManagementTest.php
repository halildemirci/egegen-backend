<?php

use App\Models\Product;
use App\Models\ProductType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function adminUploadHeaders(): array
{
    $admin = User::factory()->admin()->create();
    $plainTextToken = 'multipart-admin-token';

    $admin->apiTokens()->create([
        'name' => 'uploads',
        'token_hash' => hash('sha256', $plainTextToken),
        'expires_at' => now()->addDay(),
    ]);

    return [
        'Authorization' => "Bearer {$plainTextToken}",
        'Accept' => 'application/json',
    ];
}

test('admins can create products through the admin api including uploads', function () {
    Storage::fake('public');
    config(['filesystems.default' => 'public']);

    $productType = ProductType::factory()->create();

    $response = $this->withHeaders(adminUploadHeaders())
        ->post('/api/v1/yonetim/urunler', [
            'product_type_id' => $productType->id,
            'name' => 'Panel Tee',
            'slug' => 'panel-tee',
            'sku' => 'PANEL-TEE',
            'base_price' => 49.90,
            'base_stock' => 4,
            'status' => 'active',
            'option_groups' => [
                [
                    'name' => 'Color',
                    'code' => 'color',
                    'sort_order' => 0,
                    'values' => [
                        ['label' => 'Black', 'value' => 'black', 'sort_order' => 0],
                    ],
                ],
            ],
            'variations' => [
                [
                    'sku' => 'PANEL-TEE-BLK',
                    'price' => 59.90,
                    'stock' => 3,
                    'is_active' => 1,
                    'combination' => [
                        ['group_code' => 'color', 'value' => 'black'],
                    ],
                ],
            ],
            'images' => [
                UploadedFile::fake()->image('tee.jpg'),
            ],
        ]);

    $product = Product::query()->where('slug', 'panel-tee')->firstOrFail();

    $response->assertCreated();

    expect($product->media()->count())->toBe(1);
    Storage::disk('public')->assertExists($product->media()->first()->path);
});

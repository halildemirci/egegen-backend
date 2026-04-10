<?php

use App\Models\FieldTemplate;
use App\Models\Product;
use App\Models\ProductFieldValue;
use App\Models\ProductMedia;
use App\Models\ProductOptionGroup;
use App\Models\ProductType;
use App\Models\ProductVariation;
use App\ProductStatus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

test('product list api returns only active catalog items', function () {
    Storage::fake('public');
    config(['filesystems.default' => 'public']);

    $productType = ProductType::factory()->create();

    $activeProduct = Product::factory()->create([
        'product_type_id' => $productType->id,
        'name' => 'Catalog Shirt',
        'slug' => 'catalog-shirt',
        'short_description' => 'Catalog item',
        'status' => ProductStatus::Active,
        'base_stock' => 3,
    ]);

    ProductMedia::factory()->create([
        'product_id' => $activeProduct->id,
        'path' => 'products/catalog-shirt.jpg',
        'is_primary' => true,
    ]);

    Product::factory()->create([
        'product_type_id' => $productType->id,
        'slug' => 'hidden-catalog-shirt',
        'status' => ProductStatus::Draft,
    ]);

    $this->getJson('/api/v1/urunler')
        ->assertSuccessful()
        ->assertJsonCount(1)
        ->assertJsonPath('0.slug', 'catalog-shirt')
        ->assertJsonPath('0.primary_media.url', '/storage/products/catalog-shirt.jpg')
        ->assertJsonPath('0.total_stock', 3)
        ->assertJsonPath('0.in_stock', true);
});

test('product detail api returns media and variations', function () {
    Storage::fake('public');
    config(['filesystems.default' => 'public']);

    $productType = ProductType::factory()->create();
    $product = Product::factory()->create([
        'product_type_id' => $productType->id,
        'slug' => 'basic-shirt',
        'status' => ProductStatus::Active,
    ]);

    ProductMedia::factory()->create([
        'product_id' => $product->id,
        'path' => 'products/basic-shirt.jpg',
        'is_primary' => true,
    ]);

    $fieldTemplate = FieldTemplate::factory()->create([
        'key' => 'material',
        'label' => 'Material',
        'field_type' => 'input',
        'sort_order' => 0,
    ]);

    ProductFieldValue::factory()->create([
        'product_id' => $product->id,
        'field_template_id' => $fieldTemplate->id,
        'value' => ['Cotton'],
    ]);

    $sizeGroup = ProductOptionGroup::factory()->create([
        'product_id' => $product->id,
        'name' => 'Size',
        'code' => 'size',
    ]);

    $medium = $sizeGroup->values()->create([
        'label' => 'Medium',
        'value' => 'm',
        'sort_order' => 0,
    ]);

    $variation = ProductVariation::factory()->create([
        'product_id' => $product->id,
        'price' => 89.90,
        'stock' => 7,
        'combination_signature' => 'size=m',
    ]);

    $variation->optionValues()->sync([$medium->id]);

    $this->getJson('/api/v1/urunler/basic-shirt')
        ->assertSuccessful()
        ->assertJsonPath('slug', 'basic-shirt')
        ->assertJsonPath('fields.0.key', 'material')
        ->assertJsonPath('fields.0.value', 'Cotton')
        ->assertJsonPath('variation_attributes.0.code', 'size')
        ->assertJsonPath('variations.0.stock', 7)
        ->assertJsonPath('seo.title', $product->seo_title)
        ->assertJsonPath('media.0.is_primary', true)
        ->assertJsonPath('media.0.url', '/storage/products/basic-shirt.jpg');
});

test('product detail api returns product specific fields', function () {
    $productType = ProductType::factory()->create();
    $product = Product::factory()->create([
        'product_type_id' => $productType->id,
        'slug' => 'custom-field-shirt',
        'status' => ProductStatus::Active,
    ]);

    $globalTemplate = FieldTemplate::factory()->create([
        'key' => 'material',
        'label' => 'Material',
        'field_type' => 'input',
        'sort_order' => 0,
    ]);

    $productTemplate = FieldTemplate::factory()->create([
        'product_id' => $product->id,
        'key' => 'fit_note',
        'label' => 'Fit Note',
        'field_type' => 'input',
        'is_interactive' => true,
        'sort_order' => 1,
    ]);

    ProductFieldValue::factory()->create([
        'product_id' => $product->id,
        'field_template_id' => $globalTemplate->id,
        'value' => ['Cotton'],
    ]);

    ProductFieldValue::factory()->create([
        'product_id' => $product->id,
        'field_template_id' => $productTemplate->id,
        'value' => ['Dar kalip'],
    ]);

    $this->getJson('/api/v1/urunler/custom-field-shirt')
        ->assertSuccessful()
        ->assertJsonPath('fields.0.scope', 'global')
        ->assertJsonPath('fields.0.key', 'material')
        ->assertJsonPath('fields.0.value', 'Cotton')
        ->assertJsonPath('fields.1.scope', 'product')
        ->assertJsonPath('fields.1.key', 'fit_note')
        ->assertJsonPath('fields.1.is_interactive', true)
        ->assertJsonPath('fields.1.value', 'Dar kalip');
});

test('inactive products are not exposed publicly', function () {
    $product = Product::factory()->create([
        'slug' => 'hidden-shirt',
        'status' => ProductStatus::Draft,
    ]);

    $this->getJson("/api/v1/urunler/{$product->slug}")
        ->assertNotFound();
});

test('products without variations still expose base price and stock', function () {
    $product = Product::factory()->create([
        'slug' => 'single-item',
        'status' => ProductStatus::Active,
        'base_price' => 129.90,
        'base_stock' => 12,
    ]);

    $this->getJson("/api/v1/urunler/{$product->slug}")
        ->assertSuccessful()
        ->assertJsonPath('base_price', 129.9)
        ->assertJsonPath('base_stock', 12)
        ->assertJsonCount(0, 'variations');
});

test('public product detail cache is invalidated after admin update', function () {
    config(['cache.default' => 'array']);
    Cache::flush();

    $admin = \App\Models\User::factory()->admin()->create();
    $plainTextToken = 'product-cache-token';

    $admin->apiTokens()->create([
        'name' => 'cache',
        'token_hash' => hash('sha256', $plainTextToken),
        'expires_at' => now()->addDay(),
    ]);

    $productType = ProductType::factory()->create();
    $product = Product::factory()->create([
        'product_type_id' => $productType->id,
        'name' => 'Old Name',
        'slug' => 'cache-shirt',
        'status' => ProductStatus::Active,
    ]);

    $this->getJson('/api/v1/urunler/cache-shirt')
        ->assertSuccessful()
        ->assertJsonPath('name', 'Old Name');

    $product->update(['name' => 'Stale Name']);

    $this->getJson('/api/v1/urunler/cache-shirt')
        ->assertSuccessful()
        ->assertJsonPath('name', 'Old Name');

    $this->withToken($plainTextToken)
        ->putJson("/api/v1/yonetim/urunler/{$product->id}", [
            'product_type_id' => $productType->id,
            'name' => 'Fresh Name',
            'slug' => 'cache-shirt',
            'sku' => $product->sku,
            'base_price' => 19.90,
            'base_stock' => 4,
            'status' => 'active',
        ])
        ->assertSuccessful();

    $this->getJson('/api/v1/urunler/cache-shirt')
        ->assertSuccessful()
        ->assertJsonPath('name', 'Fresh Name');
});

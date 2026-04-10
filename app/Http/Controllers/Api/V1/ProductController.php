<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductDetailResource;
use App\Http\Resources\ProductListResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    public function status(): JsonResponse
    {
        return response()->json([
            'durum' => 'tamam',
            'mesaj' => 'API calisiyor',
        ]);
    }

    public function index(): JsonResponse
    {
        $payload = Cache::remember(
            'public:products:index',
            now()->addMinutes(5),
            fn() => ProductListResource::collection(
                Product::query()
                    ->publiclyVisible()
                    ->with(['media', 'variations'])
                    ->latest()
                    ->get(),
            )->resolve(),
        );

        return response()->json($payload);
    }

    public function show(Product $product): JsonResponse
    {
        abort_unless($product->status->value === 'active', 404);

        $payload = Cache::remember(
            "public:products:slug:{$product->slug}",
            now()->addMinutes(5),
            fn() => (new ProductDetailResource(
                $product->load(['media', 'fieldValues.fieldTemplate', 'optionGroups.values', 'variations.optionValues.group']),
            ))->resolve(),
        );

        return response()->json($payload);
    }
}

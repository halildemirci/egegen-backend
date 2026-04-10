<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Products\UpsertProductAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertProductRequest;
use App\Http\Resources\AdminProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ProductController extends Controller
{
    public function __construct(protected UpsertProductAction $upsertProductAction) {}

    public function index(): AnonymousResourceCollection
    {
        return AdminProductResource::collection(
            Product::query()
                ->with(['productType', 'media', 'fieldValues.fieldTemplate', 'optionGroups.values', 'variations.optionValues.group'])
                ->latest()
                ->paginate(),
        );
    }

    public function store(UpsertProductRequest $request): JsonResponse
    {
        $product = $this->upsertProductAction->handle($request->validated());
        $this->forgetPublicProductCache($product);

        return response()->json(new AdminProductResource($product)->resolve(), Response::HTTP_CREATED);
    }

    public function show(Product $product): AdminProductResource
    {
        $product->load(['productType', 'media', 'fieldValues.fieldTemplate', 'optionGroups.values', 'variations.optionValues.group']);

        return new AdminProductResource($product);
    }

    public function update(UpsertProductRequest $request, Product $product): AdminProductResource
    {
        $previousSlug = $product->slug;
        $product = $this->upsertProductAction->handle($request->validated(), $product);
        $this->forgetPublicProductCache($product, $previousSlug);

        return new AdminProductResource($product);
    }

    public function destroy(Product $product): \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
    {
        Storage::disk(config('filesystems.default'))->delete($product->media()->pluck('path')->all());
        $slug = $product->slug;
        $product->delete();
        $this->forgetPublicProductCache(null, $slug);

        return response()->noContent();
    }

    private function forgetPublicProductCache(?Product $product = null, ?string $previousSlug = null): void
    {
        Cache::forget('public:products:index');

        if ($previousSlug !== null) {
            Cache::forget("public:products:slug:{$previousSlug}");
        }

        if ($product !== null) {
            Cache::forget("public:products:slug:{$product->slug}");
        }
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\ProductTypes\UpsertProductTypeAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertProductTypeRequest;
use App\Http\Resources\ProductTypeResource;
use App\Models\ProductType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class ProductTypeController extends Controller
{
    public function __construct(protected UpsertProductTypeAction $upsertProductTypeAction) {}

    public function index(): AnonymousResourceCollection
    {
        return ProductTypeResource::collection(ProductType::query()->orderBy('name')->paginate());
    }

    public function store(UpsertProductTypeRequest $request): JsonResponse
    {
        $productType = $this->upsertProductTypeAction->handle($request->validated());

        return response()->json(new ProductTypeResource($productType)->resolve(), Response::HTTP_CREATED);
    }

    public function show(ProductType $productType): ProductTypeResource
    {
        return new ProductTypeResource($productType);
    }

    public function update(UpsertProductTypeRequest $request, ProductType $productType): ProductTypeResource
    {
        return new ProductTypeResource($this->upsertProductTypeAction->handle($request->validated(), $productType));
    }

    public function destroy(ProductType $productType): Response
    {
        abort_if($productType->products()->exists(), 422, 'Bu urun tipi mevcut urunlerde kullanildigi icin silinemez.');

        $productType->delete();

        return response()->noContent();
    }
}

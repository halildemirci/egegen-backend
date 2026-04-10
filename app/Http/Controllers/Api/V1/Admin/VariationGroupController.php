<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\VariationGroups\UpsertVariationGroupAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertVariationGroupRequest;
use App\Http\Resources\VariationGroupResource;
use App\Models\VariationGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class VariationGroupController extends Controller
{
    public function __construct(protected UpsertVariationGroupAction $upsertVariationGroupAction) {}

    public function index(): JsonResponse
    {
        $payload = Cache::remember(
            'admin:variation-groups:index',
            now()->addMinutes(10),
            fn() => VariationGroupResource::collection($this->variationGroups())->resolve(),
        );

        return response()->json([
            'success' => true,
            'data' => $payload,
        ]);
    }

    public function store(UpsertVariationGroupRequest $request): JsonResponse
    {
        $this->upsertVariationGroupAction->handle($request->payload());
        Cache::forget('admin:variation-groups:index');

        return response()->json([
            'success' => true,
            'data' => VariationGroupResource::collection($this->variationGroups())->resolve(),
        ]);
    }

    public function update(UpsertVariationGroupRequest $request, VariationGroup $variationGroup): JsonResponse
    {
        $this->upsertVariationGroupAction->handle($request->payload(), $variationGroup);
        Cache::forget('admin:variation-groups:index');

        return response()->json([
            'success' => true,
            'data' => VariationGroupResource::collection($this->variationGroups())->resolve(),
        ]);
    }

    public function destroy(VariationGroup $variationGroup): JsonResponse
    {
        $variationGroup->delete();
        Cache::forget('admin:variation-groups:index');

        return response()->json([
            'success' => true,
            'data' => VariationGroupResource::collection($this->variationGroups())->resolve(),
        ]);
    }

    private function variationGroups()
    {
        return VariationGroup::query()->with('values')->orderBy('sort_order')->orderBy('name')->get();
    }
}

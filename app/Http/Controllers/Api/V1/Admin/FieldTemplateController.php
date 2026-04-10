<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\FieldTemplates\UpsertFieldTemplateAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertFieldTemplateRequest;
use App\Http\Resources\FieldTemplateResource;
use App\Models\FieldTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class FieldTemplateController extends Controller
{
    public function __construct(protected UpsertFieldTemplateAction $upsertFieldTemplateAction) {}

    public function index(): JsonResponse
    {
        return response()->json(
            Cache::remember(
                'admin:field-templates:index',
                now()->addMinutes(10),
                fn() => FieldTemplateResource::collection(
                    FieldTemplate::query()->whereNull('product_id')->orderBy('sort_order')->orderBy('label')->get(),
                )->resolve(),
            ),
        );
    }

    public function store(UpsertFieldTemplateRequest $request): JsonResponse
    {
        $fieldTemplate = $this->upsertFieldTemplateAction->handle($request->validated());
        Cache::forget('admin:field-templates:index');

        return response()->json(new FieldTemplateResource($fieldTemplate)->resolve(), Response::HTTP_CREATED);
    }

    public function show(FieldTemplate $fieldTemplate): FieldTemplateResource
    {
        abort_if($fieldTemplate->product_id !== null, 404);

        return new FieldTemplateResource($fieldTemplate);
    }

    public function update(UpsertFieldTemplateRequest $request, FieldTemplate $fieldTemplate): FieldTemplateResource
    {
        abort_if($fieldTemplate->product_id !== null, 404);

        $fieldTemplate = $this->upsertFieldTemplateAction->handle($request->validated(), $fieldTemplate);
        Cache::forget('admin:field-templates:index');

        return new FieldTemplateResource($fieldTemplate);
    }

    public function destroy(FieldTemplate $fieldTemplate): Response
    {
        abort_if($fieldTemplate->product_id !== null, 404);

        $fieldTemplate->delete();
        Cache::forget('admin:field-templates:index');

        return response()->noContent();
    }
}

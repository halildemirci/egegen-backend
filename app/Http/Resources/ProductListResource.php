<?php

namespace App\Http\Resources;

use App\Models\ProductVariation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $primaryMedia = $this->media->firstWhere('is_primary', true) ?? $this->media->first();
        $aktifVaryasyonlar = $this->variations->where('is_active', true);
        $totalStock = $aktifVaryasyonlar->isNotEmpty()
            ? $aktifVaryasyonlar->sum(fn(ProductVariation $variation): int => $variation->stock)
            : $this->base_stock;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'short_description' => $this->short_description,
            'base_price' => (float) $this->base_price,
            'base_stock' => $this->base_stock,
            'primary_media' => $primaryMedia !== null ? [
                'id' => $primaryMedia->id,
                'url' => $primaryMedia->publicUrl(),
                'alt_text' => $primaryMedia->alt_text,
                'is_primary' => $primaryMedia->is_primary,
            ] : null,
            'media' => $this->media
                ->map(
                    fn($media): array => [
                        'id' => $media->id,
                        'url' => $media->publicUrl(),
                        'alt_text' => $media->alt_text,
                        'sort_order' => $media->sort_order,
                        'is_primary' => $media->is_primary,
                    ],
                )
                ->values()
                ->all(),
            'has_variations' => $aktifVaryasyonlar->isNotEmpty(),
            'total_stock' => $totalStock,
            'in_stock' => $totalStock > 0,
        ];
    }
}

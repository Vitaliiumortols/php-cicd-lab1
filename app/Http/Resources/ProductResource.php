<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Product',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'model_name', type: 'string', example: 'iPhone 16 Pro'),
        new OA\Property(property: 'sku', type: 'string', example: 'IPH-16-PRO-256'),
        new OA\Property(property: 'color', type: 'string', example: 'Titanium'),
        new OA\Property(property: 'storage_gb', type: 'integer', example: 256),
        new OA\Property(property: 'price', type: 'number', format: 'float', example: 54999.00),
        new OA\Property(property: 'stock_qty', type: 'integer', example: 10),
        new OA\Property(property: 'available_qty', type: 'integer', example: 8),
        new OA\Property(property: 'active', type: 'boolean', example: true),
        new OA\Property(property: 'owner_id', type: 'integer', example: 2),
    ],
)]
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'model_name' => $this->model_name,
            'sku' => $this->sku,
            'color' => $this->color,
            'storage_gb' => $this->storage_gb,
            'price' => $this->price_kop / 100,
            'stock_qty' => $this->stock_qty,
            'reserved_qty' => $this->reserved_qty,
            'available_qty' => $this->availableQty(),
            'active' => $this->active,
            'owner_id' => $this->user_id,
            'owner' => $this->whenLoaded('owner', fn () => [
                'id' => $this->owner?->id,
                'name' => $this->owner?->name,
            ]),
            'category' => $this->whenLoaded('category', fn () => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'active' => $this->category->active,
            ] : null),
            'tags' => $this->whenLoaded('tags', fn () => $this->tags->map(fn ($tag) => [
                'id' => $tag->id,
                'name' => $tag->name,
                'active' => $tag->active,
            ])->values()),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

class ProductApiController extends Controller
{
    #[OA\Get(
        path: '/products',
        summary: 'Отримати активні товари з пагінацією',
        tags: ['Products'],
        parameters: [
            new OA\Parameter(name: 'search', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'category_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1)),
        ],
        responses: [new OA\Response(response: 200, description: 'Пагінований список ProductResource')],
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Product::class);

        $products = Product::query()
            ->with([
                'owner:id,name',
                'category:id,name,active',
                'tags' => fn ($query) => $query->select('tags.id', 'tags.name', 'tags.active')->where('tags.active', true),
            ])
            ->where('active', true)
            ->where(fn ($query) => $query
                ->whereNull('category_id')
                ->orWhereHas('category', fn ($categories) => $categories->where('active', true)))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = trim((string) $request->input('search'));
                $query->where(fn ($builder) => $builder
                    ->where('model_name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%"));
            })
            ->when($request->filled('category_id'), fn ($query) => $query->where('category_id', $request->integer('category_id')))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return ProductResource::collection($products);
    }

    #[OA\Get(
        path: '/products/{product}',
        summary: 'Отримати один товар',
        tags: ['Products'],
        parameters: [new OA\Parameter(name: 'product', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Дані товару', content: new OA\JsonContent(ref: '#/components/schemas/Product')),
            new OA\Response(response: 403, description: 'Неактивний товар недоступний'),
            new OA\Response(response: 404, description: 'Товар не знайдено'),
        ],
    )]
    public function show(Product $product): ProductResource
    {
        $this->authorize('view', $product);

        return new ProductResource($product->load([
            'owner:id,name',
            'category:id,name,active',
            'tags' => fn ($query) => $query->select('tags.id', 'tags.name', 'tags.active')->where('tags.active', true),
        ]));
    }

    #[OA\Post(
        path: '/products',
        summary: 'Створити товар від імені поточного користувача',
        security: [['bearerAuth' => []]],
        tags: ['Products'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['model_name', 'sku', 'color', 'storage_gb', 'price_kop', 'stock_qty'],
            properties: [
                new OA\Property(property: 'model_name', type: 'string', example: 'iPhone 16 Pro'),
                new OA\Property(property: 'sku', type: 'string', example: 'IPH-16-PRO-256'),
                new OA\Property(property: 'color', type: 'string', example: 'Titanium'),
                new OA\Property(property: 'storage_gb', type: 'integer', example: 256),
                new OA\Property(property: 'price_kop', type: 'integer', example: 5499900),
                new OA\Property(property: 'stock_qty', type: 'integer', example: 10),
                new OA\Property(property: 'category_id', type: 'integer', nullable: true, example: 1),
                new OA\Property(property: 'tags', type: 'array', items: new OA\Items(type: 'integer'), example: [1, 2]),
            ],
        )),
        responses: [
            new OA\Response(response: 201, description: 'Товар створено'),
            new OA\Response(response: 401, description: 'Bearer-токен відсутній'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ],
    )]
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Product::class);
        $validated = $this->validated($request);
        $tags = $validated['tags'] ?? [];
        unset($validated['tags']);
        $validated['user_id'] = $request->user()->id;
        $validated['active'] = $request->boolean('active', true);

        $product = Product::create($validated);
        $product->tags()->sync($tags);

        return (new ProductResource($product->load(['owner:id,name', 'category:id,name,active', 'tags:id,name,active'])))
            ->response()
            ->setStatusCode(201);
    }

    #[OA\Put(
        path: '/products/{product}',
        summary: 'Оновити власний товар',
        security: [['bearerAuth' => []]],
        tags: ['Products'],
        parameters: [new OA\Parameter(name: 'product', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['model_name', 'sku', 'color', 'storage_gb', 'price_kop', 'stock_qty'],
            properties: [
                new OA\Property(property: 'model_name', type: 'string', example: 'iPhone 16 Pro Max'),
                new OA\Property(property: 'sku', type: 'string', example: 'IPH-16-PM-256'),
                new OA\Property(property: 'color', type: 'string', example: 'Black Titanium'),
                new OA\Property(property: 'storage_gb', type: 'integer', example: 256),
                new OA\Property(property: 'price_kop', type: 'integer', example: 5999900),
                new OA\Property(property: 'stock_qty', type: 'integer', example: 8),
                new OA\Property(property: 'category_id', type: 'integer', nullable: true),
                new OA\Property(property: 'tags', type: 'array', items: new OA\Items(type: 'integer')),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Товар оновлено'),
            new OA\Response(response: 401, description: 'Bearer-токен відсутній'),
            new OA\Response(response: 403, description: 'Товар належить іншому користувачу'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ],
    )]
    public function update(Request $request, Product $product): ProductResource
    {
        $this->authorize('update', $product);
        $validated = $this->validated($request, $product);
        $tags = $validated['tags'] ?? [];
        unset($validated['tags']);
        $validated['active'] = $request->boolean('active', $product->active);

        $product->update($validated);
        $product->tags()->sync($tags);

        return new ProductResource($product->load(['owner:id,name', 'category:id,name,active', 'tags:id,name,active']));
    }

    #[OA\Delete(
        path: '/products/{product}',
        summary: 'Видалити або архівувати власний товар',
        security: [['bearerAuth' => []]],
        tags: ['Products'],
        parameters: [new OA\Parameter(name: 'product', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Товар видалено або архівовано'),
            new OA\Response(response: 401, description: 'Bearer-токен відсутній'),
            new OA\Response(response: 403, description: 'Товар належить іншому користувачу'),
            new OA\Response(response: 422, description: 'Товар має активний резерв'),
        ],
    )]
    public function destroy(Product $product): JsonResponse
    {
        $this->authorize('delete', $product);

        if ($product->reserved_qty > 0) {
            return response()->json(['message' => 'Товар має активний резерв.'], 422);
        }

        $hasOrderHistory = $product->orderItems()->exists();
        $hasOrderHistory ? $product->update(['active' => false]) : $product->delete();

        return response()->json([
            'status' => $hasOrderHistory ? 'archived' : 'deleted',
            'message' => $hasOrderHistory
                ? 'Товар архівовано, історію замовлень збережено.'
                : 'Товар видалено.',
        ]);
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('active', true)],
            'model_name' => ['required', 'string', 'min:2', 'max:100'],
            'color' => ['required', 'string', 'min:2', 'max:50'],
            'storage_gb' => ['required', 'integer', 'min:64', 'max:2048'],
            'sku' => ['required', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($product)],
            'price_kop' => ['required', 'integer', 'min:1'],
            'stock_qty' => ['required', 'integer', 'min:0'],
            'reserved_qty' => ['nullable', 'integer', 'min:0', 'lte:stock_qty'],
            'active' => ['nullable', 'boolean'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', Rule::exists('tags', 'id')->where('active', true)],
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $this->authorize('viewAny', Category::class);
        $categories = Category::withCount('products')->orderBy('name');

        return $request->expectsJson()
            ? response()->json($categories->get())
            : view('categories.index', ['categories' => $categories->paginate(10)]);
    }

    public function create(): View
    {
        $this->authorize('create', Category::class);

        return view('categories.create');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorize('create', Category::class);
        $data = $this->validated($request);
        $data['active'] = $request->boolean('active');
        $category = Category::create($data);

        return $request->expectsJson()
            ? response()->json($category, 201)
            : redirect()->route('categories.index')->with('success', 'Категорію створено.');
    }

    public function show(Category $category, Request $request): View|JsonResponse
    {
        $this->authorize('view', $category);
        $category->load(['products.tags']);

        return $request->expectsJson()
            ? response()->json($category)
            : view('categories.show', ['category' => $category]);
    }

    public function edit(Category $category): View
    {
        $this->authorize('update', $category);

        return view('categories.edit', ['category' => $category]);
    }

    public function update(Request $request, Category $category): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $category);
        $data = $this->validated($request, $category);
        $data['active'] = $request->boolean('active');
        $category->update($data);

        return $request->expectsJson()
            ? response()->json($category)
            : redirect()->route('categories.show', $category)->with('success', 'Категорію оновлено.');
    }

    public function destroy(Category $category, Request $request): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $category);

        if ($category->products()->exists()) {
            $category->update(['active' => false]);
            $status = 'deactivated';
            $message = 'Категорію деактивовано без видалення пов’язаних товарів.';
        } else {
            $category->delete();
            $status = 'deleted';
            $message = 'Категорію видалено.';
        }

        return $request->expectsJson()
            ? response()->json(['status' => $status, 'message' => $message])
            : redirect()->route('categories.index')->with('success', $message);
    }

    public function toggleActive(Category $category, Request $request): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $category);
        $category->update(['active' => ! $category->active]);

        $message = $category->active ? 'Категорію активовано.' : 'Категорію деактивовано.';

        return $request->expectsJson()
            ? response()->json(['status' => 'updated', 'active' => $category->active, 'message' => $message])
            : back()->with('success', $message);
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')->ignore($category)],
            'slug' => ['required', 'string', 'max:100', 'alpha_dash:ascii', Rule::unique('categories')->ignore($category)],
            'description' => ['nullable', 'string', 'max:1000'],
            'active' => ['nullable', 'boolean'],
        ]);
    }
}

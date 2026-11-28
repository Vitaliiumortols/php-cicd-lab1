<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TagController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $this->authorize('viewAny', Tag::class);
        $tags = Tag::withCount('products')->orderBy('name');

        return $request->expectsJson()
            ? response()->json($tags->get())
            : view('tags.index', ['tags' => $tags->paginate(10)]);
    }

    public function create(): View
    {
        $this->authorize('create', Tag::class);

        return view('tags.create');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorize('create', Tag::class);
        $data = $this->validated($request);
        $data['active'] = $request->boolean('active');
        $tag = Tag::create($data);

        return $request->expectsJson()
            ? response()->json($tag, 201)
            : redirect()->route('tags.index')->with('success', 'Тег створено.');
    }

    public function show(Tag $tag, Request $request): View|JsonResponse
    {
        $this->authorize('view', $tag);
        $tag->load('products.category');

        return $request->expectsJson()
            ? response()->json($tag)
            : view('tags.show', ['tag' => $tag]);
    }

    public function edit(Tag $tag): View
    {
        $this->authorize('update', $tag);

        return view('tags.edit', ['tag' => $tag]);
    }

    public function update(Request $request, Tag $tag): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $tag);
        $data = $this->validated($request, $tag);
        $data['active'] = $request->boolean('active');
        $tag->update($data);

        return $request->expectsJson()
            ? response()->json($tag)
            : redirect()->route('tags.show', $tag)->with('success', 'Тег оновлено.');
    }

    public function destroy(Tag $tag, Request $request): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $tag);

        if ($tag->products()->exists()) {
            $tag->update(['active' => false]);
            $status = 'deactivated';
            $message = 'Тег деактивовано, зв’язки з товарами збережено.';
        } else {
            $tag->delete();
            $status = 'deleted';
            $message = 'Тег видалено.';
        }

        return $request->expectsJson()
            ? response()->json(['status' => $status, 'message' => $message])
            : redirect()->route('tags.index')->with('success', $message);
    }

    public function toggleActive(Tag $tag, Request $request): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $tag);
        $tag->update(['active' => ! $tag->active]);

        $message = $tag->active ? 'Тег активовано.' : 'Тег деактивовано.';

        return $request->expectsJson()
            ? response()->json(['status' => 'updated', 'active' => $tag->active, 'message' => $message])
            : back()->with('success', $message);
    }

    private function validated(Request $request, ?Tag $tag = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('tags')->ignore($tag)],
            'slug' => ['required', 'string', 'max:100', 'alpha_dash:ascii', Rule::unique('tags')->ignore($tag)],
            'active' => ['nullable', 'boolean'],
        ]);
    }
}

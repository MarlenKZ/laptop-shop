<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::with('parent')
            ->withCount(['products', 'children'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json($categories);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'exists:categories,id'],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['boolean'],
        ]);

        $data['slug'] = $this->makeUniqueSlug($data['name']);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $data['is_active'] ?? true;

        return response()->json(Category::create($data), 201);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'exists:categories,id'],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['boolean'],
        ]);

        $newParentId = $data['parent_id'] ?? null;
        if ($newParentId && $this->createsCycle($category->id, (int) $newParentId)) {
            return response()->json([
                'message' => 'Нельзя переместить категорию внутрь самой себя или её подкатегории.',
            ], 422);
        }

        $category->update($data);

        return response()->json($category);
    }

    public function destroy(Category $category): JsonResponse
    {
        if ($category->children()->exists() || $category->products()->exists()) {
            return response()->json([
                'message' => 'Сначала удалите или перенесите вложенные подкатегории и товары.',
            ], 422);
        }

        $category->delete();

        return response()->json(['deleted' => true]);
    }

    private function createsCycle(int $categoryId, int $targetParentId): bool
    {
        $currentId = $targetParentId;
        while ($currentId !== null) {
            if ($currentId === $categoryId) {
                return true;
            }
            $currentId = Category::where('id', $currentId)->value('parent_id');
        }

        return false;
    }

    private function makeUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;
        while (Category::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}

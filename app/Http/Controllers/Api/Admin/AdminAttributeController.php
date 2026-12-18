<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\AttributeOption;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminAttributeController extends Controller
{
    public function index(): JsonResponse
    {
        $attributes = Attribute::with(['options', 'categories:id,name'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json($attributes);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:string,select,number,boolean'],
            'unit' => ['nullable', 'string', 'max:20'],
            'is_filterable' => ['boolean'],
            'sort_order' => ['nullable', 'integer'],
            'category_ids' => ['array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'options_text' => ['nullable', 'string'],
        ]);

        $attr = Attribute::create([
            'name' => $data['name'],
            'slug' => $this->makeUniqueSlug($data['name']),
            'type' => $data['type'],
            'unit' => $data['unit'] ?? null,
            'is_filterable' => $data['is_filterable'] ?? true,
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        $attr->categories()->sync($data['category_ids'] ?? []);
        $this->syncOptions($attr, $data['options_text'] ?? '');

        return response()->json($attr->load(['options', 'categories:id,name']), 201);
    }

    public function update(Request $request, Attribute $attribute): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:string,select,number,boolean'],
            'unit' => ['nullable', 'string', 'max:20'],
            'is_filterable' => ['boolean'],
            'sort_order' => ['nullable', 'integer'],
            'category_ids' => ['array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'options_text' => ['nullable', 'string'],
        ]);

        $attribute->update([
            'name' => $data['name'],
            'type' => $data['type'],
            'unit' => $data['unit'] ?? null,
            'is_filterable' => $data['is_filterable'] ?? true,
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        $attribute->categories()->sync($data['category_ids'] ?? []);
        $this->syncOptions($attribute, $data['options_text'] ?? '');

        return response()->json($attribute->load(['options', 'categories:id,name']));
    }

    public function destroy(Attribute $attribute): JsonResponse
    {
        $attribute->delete();

        return response()->json(['deleted' => true]);
    }

    private function syncOptions(Attribute $attribute, string $optionsText): void
    {
        if ($attribute->type !== 'select') {
            return;
        }

        $values = collect(explode(',', $optionsText))
            ->map(fn ($v) => trim($v))
            ->filter()
            ->unique()
            ->values();

        foreach ($values as $idx => $val) {
            AttributeOption::firstOrCreate(
                ['attribute_id' => $attribute->id, 'value' => $val],
                ['sort_order' => $idx]
            );
        }
    }

    private function makeUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'attr';
        $slug = $base;
        $i = 2;
        while (Attribute::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

}

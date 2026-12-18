<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\ProductImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['category:id,name', 'mainImage', 'images', 'attributeValues'])
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(fn ($q) => $q->where('name', 'ilike', "%{$s}%")->orWhere('sku', 'ilike', "%{$s}%"));
        }

        return response()->json($query->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateProduct($request);
        $sku = !empty($data['sku']) ? $data['sku'] : $this->generateSku();

        $product = Product::create([
            'category_id' => $data['category_id'],
            'sku' => $sku,
            'name' => $data['name'],
            'slug' => Str::slug($data['name'] . '-' . $sku) . '-' . Str::lower(Str::random(4)),
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'is_price_negotiable' => $data['is_price_negotiable'] ?? false,
            'is_unique' => $data['is_unique'] ?? true,
            'quantity' => $data['quantity'] ?? 1,
            'status' => $data['status'] ?? 'in_stock',
            'is_active' => $data['is_active'] ?? true,
            'sold_at' => ($data['status'] ?? '') === 'sold' ? now() : null,
        ]);

        $this->syncAttributes($product, $request->input('attrs', []));
        $this->storeImages($product, $request);

        return response()->json($product->load(['category:id,name', 'mainImage', 'images', 'attributeValues']), 201);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $data = $this->validateProduct($request, $product->id);
        $newStatus = $data['status'] ?? $product->status;
        $soldAt = $newStatus === 'sold' ? ($product->sold_at ?? now()) : null;

        $product->update([
            'category_id' => $data['category_id'],
            'sku' => !empty($data['sku']) ? $data['sku'] : $product->sku,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'is_price_negotiable' => $data['is_price_negotiable'] ?? false,
            'is_unique' => $data['is_unique'] ?? true,
            'quantity' => $data['quantity'] ?? 1,
            'status' => $newStatus,
            'is_active' => $data['is_active'] ?? true,
            'sold_at' => $soldAt,
        ]);

        if ($request->has('attrs')) {
            $this->syncAttributes($product, $request->input('attrs', []));
        }
        $this->storeImages($product, $request);

        return response()->json($product->load(['category:id,name', 'mainImage', 'images', 'attributeValues']));
    }

    public function updateStatus(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'in:in_stock,on_order,sold']]);
        $product->update([
            'status' => $data['status'],
            'sold_at' => $data['status'] === 'sold' ? ($product->sold_at ?? now()) : null,
        ]);

        return response()->json($product);
    }

    public function duplicate(Product $product): JsonResponse
    {
        $sku = $this->generateSku();
        $copy = $product->replicate(['sku', 'slug', 'sold_at']);
        $copy->sku = $sku;
        $copy->slug = Str::slug($product->name . '-' . $sku) . '-' . Str::lower(Str::random(4));
        $copy->status = 'in_stock';
        $copy->sold_at = null;
        $copy->save();

        foreach ($product->attributeValues as $av) {
            ProductAttributeValue::create([
                'product_id' => $copy->id,
                'attribute_id' => $av->attribute_id,
                'attribute_option_id' => $av->attribute_option_id,
                'value_string' => $av->value_string,
                'value_number' => $av->value_number,
                'value_boolean' => $av->value_boolean,
            ]);
        }

        return response()->json($copy->load(['category:id,name', 'mainImage', 'images', 'attributeValues']), 201);
    }

    public function destroy(Product $product): JsonResponse
    {
        foreach ($product->images as $img) {
            Storage::disk('public')->delete($img->path);
        }
        $product->delete();

        return response()->json(['deleted' => true]);
    }

    private function validateProduct(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'sku' => ['nullable', 'string', 'max:50', 'unique:products,sku,' . ($ignoreId ?? 'NULL')],
            'name' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_price_negotiable' => ['boolean'],
            'is_unique' => ['boolean'],
            'quantity' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'in:in_stock,on_order,sold'],
            'is_active' => ['boolean'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
    }

    private function syncAttributes(Product $product, array $attrs): void
    {
        $product->attributeValues()->delete();
        foreach ($attrs as $row) {
            if (empty($row['attribute_id'])) {
                continue;
            }
            ProductAttributeValue::create([
                'product_id' => $product->id,
                'attribute_id' => (int) $row['attribute_id'],
                'attribute_option_id' => !empty($row['attribute_option_id']) ? (int) $row['attribute_option_id'] : null,
                'value_string' => $row['value_string'] ?? null,
                'value_number' => isset($row['value_number']) && $row['value_number'] !== '' ? (float) $row['value_number'] : null,
                'value_boolean' => isset($row['value_boolean']) && $row['value_boolean'] !== '' ? (bool) $row['value_boolean'] : null,
            ]);
        }
    }

    private function storeImages(Product $product, Request $request): void
    {
        if (!$request->hasFile('images')) {
            return;
        }
        $hasMain = $product->images()->where('is_main', true)->exists();
        foreach ($request->file('images') as $idx => $file) {
            $path = $file->store('products', 'public');
            ProductImage::create([
                'product_id' => $product->id,
                'path' => $path,
                'is_main' => !$hasMain && $idx === 0,
                'sort_order' => $idx,
            ]);
        }
    }

    private function generateSku(): string
    {
        $next = (Product::max('id') ?? 0) + 1;
        do {
            $sku = 'LS-' . str_pad((string) $next++, 5, '0', STR_PAD_LEFT);
        } while (Product::where('sku', $sku)->exists());

        return $sku;
    }
}

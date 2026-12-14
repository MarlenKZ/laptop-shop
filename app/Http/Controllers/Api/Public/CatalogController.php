<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ShopSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    // 1. Общие данные для шапки, подвала и меню категорий
    public function layoutData(): JsonResponse
    {
        $settings = ShopSetting::first();

        $categories = Category::whereNull('parent_id')
            ->where('is_active', true)
            ->with(['children' => fn($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'settings' => $settings,
            'categories' => $categories,
        ]);
    }

    // 2. Список товаров с поиском, фильтрацией и сортировкой
    public function products(Request $request): JsonResponse
    {
        $query = Product::where('is_active', true)
            ->with(['category', 'mainImage', 'attributeValues.attribute', 'attributeValues.option']);

        // Фильтр по категории (включая дочерние подкатегории)
        if ($request->filled('category')) {
            $category = Category::where('slug', $request->category)->with('children')->first();
            if ($category) {
                $categoryIds = $category->children->pluck('id')->push($category->id);
                $query->whereIn('category_id', $categoryIds);
            }
        }

        // Поиск по названию, модели или артикулу (SKU)
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('sku', 'ilike', "%{$search}%");
            });
        }

        // Фильтр по цене
        if ($request->filled('price_min')) {
            $query->where('price', '>=', (float)$request->price_min);
        }
        if ($request->filled('price_max')) {
            $query->where('price', '<=', (float)$request->price_max);
        }

        // Фильтр по наличию (по умолчанию показываем все или фильтруем по запросу)
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Фильтр по динамическим атрибутам (например: attrs[cpu]=1&attrs[ram-size]=16)
        if ($request->filled('attrs') && is_array($request->attrs)) {
            foreach ($request->attrs as $slug => $val) {
                if ($val === '' || $val === null) {
                    continue;
                }
                $query->whereHas('attributeValues', function ($q) use ($slug, $val) {
                    $q->whereHas('attribute', fn($aq) => $aq->where('slug', $slug))
                        ->where(function ($vq) use ($val) {
                            $vq->where('attribute_option_id', is_numeric($val) ? (int)$val : 0)
                                ->orWhere('value_number', is_numeric($val) ? (float)$val : null)
                                ->orWhere('value_string', 'ilike', "%{$val}%");
                        });
                });
            }
        }

        // Сортировка
        match ($request->get('sort')) {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            default => $query->orderByRaw("CASE WHEN status = 'sold' THEN 1 ELSE 0 END")
                ->orderByDesc('created_at'),
        };

        return response()->json($query->paginate(12));
    }

    // 3. Доступные фильтры для выбранной категории
    public function categoryFilters(string $slug): JsonResponse
    {
        $category = Category::where('slug', $slug)
            ->with(['attributes' => fn($q) => $q->where('is_filterable', true)->with('options')])
            ->firstOrFail();

        return response()->json([
            'category' => $category,
            'attributes' => $category->attributes,
        ]);
    }

    // 4. Детальная страница товара + похожие товары
    public function productShow(string $slug): JsonResponse
    {
        $product = Product::where('slug', $slug)
            ->where('is_active', true)
            ->with(['category', 'images', 'mainImage', 'attributeValues.attribute', 'attributeValues.option'])
            ->firstOrFail();

        $similar = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->where('status', '!=', 'sold')
            ->with(['category', 'mainImage', 'attributeValues.attribute', 'attributeValues.option'])
            ->limit(4)
            ->get();

        return response()->json([
            'product' => $product,
            'similar' => $similar,
        ]);
    }

}

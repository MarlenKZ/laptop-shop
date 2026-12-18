<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ShopSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function stats(): JsonResponse
    {
        return response()->json([
            'total_products' => Product::count(),
            'in_stock' => Product::where('status', 'in_stock')->count(),
            'on_order' => Product::where('status', 'on_order')->count(),
            'sold' => Product::where('status', 'sold')->count(),
            'sold_sum' => (float) Product::where('status', 'sold')->sum('price'),
            'categories_count' => Category::count(),
        ]);
    }

    public function getSettings(): JsonResponse
    {
        $settings = ShopSetting::firstOrCreate(['id' => 1], ['shop_name' => 'Laptop Shop']);

        return response()->json($settings);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $data = $request->validate([
            'shop_name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'currency_symbol' => ['required', 'string', 'max:10'],
            'phone' => ['nullable', 'string', 'max:50'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'telegram' => ['nullable', 'string', 'max:100'],
            'instagram' => ['nullable', 'string', 'max:100'],
            'share_message_template' => ['nullable', 'string', 'max:500'],
        ]);

        $settings = ShopSetting::firstOrCreate(['id' => 1]);
        $settings->update($data);

        return response()->json($settings);
    }
}

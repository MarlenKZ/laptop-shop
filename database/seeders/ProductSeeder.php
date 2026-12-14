<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Attribute;
use App\Models\AttributeOption;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use Illuminate\Support\Str;
class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $cats = Category::pluck('id', 'slug');
        $attrs = Attribute::pluck('id', 'slug');
        $opts = AttributeOption::pluck('id', 'value');

        $items = [
            [
                'category_id' => $cats['business-laptops'],
                'sku' => 'LS-00001',
                'name' => 'Lenovo ThinkPad T480',
                'price' => 135000,
                'is_unique' => true,
                'quantity' => 1,
                'status' => 'in_stock',
                'description' => 'Бизнес-ноутбук в отличном состоянии. Чистка от пыли, свежая термопаста, два аккумулятора.',
                'values' => [
                    'brand' => ['attribute_option_id' => $opts['Lenovo']],
                    'cpu' => ['attribute_option_id' => $opts['Intel Core i5']],
                    'ram-size' => ['value_number' => 16],
                    'storage-size' => ['value_number' => 512],
                    'screen-size' => ['value_number' => 14],
                    'condition' => ['attribute_option_id' => $opts['Отличное']],
                    'keyboard-backlight' => ['value_boolean' => true],
                ],
            ],
            [
                'category_id' => $cats['gaming-laptops'],
                'sku' => 'LS-00002',
                'name' => 'ASUS TUF Gaming F15 (GTX 1650)',
                'price' => 245000,
                'is_unique' => true,
                'quantity' => 1,
                'status' => 'in_stock',
                'description' => 'Игровой ноутбук, экран 144 Гц, система охлаждения обслужена.',
                'values' => [
                    'brand' => ['attribute_option_id' => $opts['ASUS']],
                    'cpu' => ['attribute_option_id' => $opts['Intel Core i7']],
                    'ram-size' => ['value_number' => 16],
                    'storage-size' => ['value_number' => 512],
                    'screen-size' => ['value_number' => 15.6],
                    'condition' => ['attribute_option_id' => $opts['Отличное']],
                    'keyboard-backlight' => ['value_boolean' => true],
                ],
            ],
            [
                'category_id' => $cats['work-laptops'],
                'sku' => 'LS-00003',
                'name' => 'HP ProBook 450 G7',
                'price' => 120000,
                'is_unique' => true,
                'quantity' => 1,
                'status' => 'in_stock',
                'description' => 'Отличный вариант для офиса и учёбы. Металлическая крышка, быстрый NVMe SSD.',
                'values' => [
                    'brand' => ['attribute_option_id' => $opts['HP']],
                    'cpu' => ['attribute_option_id' => $opts['Intel Core i5']],
                    'ram-size' => ['value_number' => 8],
                    'storage-size' => ['value_number' => 256],
                    'screen-size' => ['value_number' => 15.6],
                    'condition' => ['attribute_option_id' => $opts['Хорошее']],
                    'keyboard-backlight' => ['value_boolean' => false],
                ],
            ],
            [
                'category_id' => $cats['business-laptops'],
                'sku' => 'LS-00004',
                'name' => 'Apple MacBook Air 13 (M1, 2020)',
                'price' => 290000,
                'is_unique' => true,
                'quantity' => 1,
                'status' => 'sold',
                'sold_at' => now()->subDays(2),
                'description' => 'Тонкий, бесшумный, ёмкость АКБ 89%. Оригинальная зарядка в комплекте.',
                'values' => [
                    'brand' => ['attribute_option_id' => $opts['Apple']],
                    'cpu' => ['attribute_option_id' => $opts['Apple M1']],
                    'ram-size' => ['value_number' => 8],
                    'storage-size' => ['value_number' => 256],
                    'screen-size' => ['value_number' => 13.3],
                    'condition' => ['attribute_option_id' => $opts['Как новый']],
                    'keyboard-backlight' => ['value_boolean' => true],
                ],
            ],
            [
                'category_id' => $cats['ram'],
                'sku' => 'LS-00005',
                'name' => 'ОЗУ Kingston DDR4 8GB SO-DIMM 2666MHz',
                'price' => 9500,
                'is_unique' => false,
                'quantity' => 6,
                'status' => 'in_stock',
                'description' => 'Проверена программой MemTest86, без ошибок.',
                'values' => [
                    'brand' => ['attribute_option_id' => $opts['Kingston']],
                    'ram-size' => ['value_number' => 8],
                    'condition' => ['attribute_option_id' => $opts['Отличное']],
                ],
            ],
            [
                'category_id' => $cats['storage'],
                'sku' => 'LS-00006',
                'name' => 'SSD Samsung 870 EVO 500GB SATA',
                'price' => 18000,
                'is_unique' => false,
                'quantity' => 4,
                'status' => 'in_stock',
                'description' => 'Здоровье диска по CrystalDiskInfo 98-100%.',
                'values' => [
                    'brand' => ['attribute_option_id' => $opts['Samsung']],
                    'storage-size' => ['value_number' => 500],
                    'condition' => ['attribute_option_id' => $opts['Отличное']],
                ],
            ],
        ];
        foreach ($items as $item) {
            $values = $item['values'];
            unset($item['values']);

            $item['slug'] = Str::slug($item['name'] . '-' . $item['sku']);
            $product = Product::create($item);

            foreach ($values as $attrSlug => $valData) {
                ProductAttributeValue::create(array_merge([
                    'product_id' => $product->id,
                    'attribute_id' => $attrs[$attrSlug],
                ], $valData));
            }
        }
    }
}

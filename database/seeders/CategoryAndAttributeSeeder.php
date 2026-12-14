<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Attribute;
use App\Models\AttributeOption;
use App\Models\Category;
use App\Models\ShopSetting;
use App\Models\User;
use Spatie\Permission\Models\Role;
class CategoryAndAttributeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Роль и учётная запись администратора
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $admin = User::firstOrCreate(
            ['email' => 'admin@laptop-shop.test'],
            ['name' => 'Асхат', 'password' => bcrypt('admin1982')]
        );
        $admin->assignRole($adminRole);

        // 2. Настройки магазина
        ShopSetting::firstOrCreate(
            ['id' => 1],
            [
                'shop_name' => 'Laptop Shop',
                'description' => 'Проверенные б/у ноутбуки, сборка, ремонт и комплектующие с гарантией.',
                'currency_symbol' => '₸',
                'phone' => '+7 (700) 123-45-67',
                'whatsapp' => '77001234567',
                'telegram' => 'askhat_laptops',
                'instagram' => 'laptop_shop_kz',
                'share_message_template' => 'Здравствуйте! Интересует товар из каталога Laptop Shop:',
            ]
        );

        // 3. Категории и подкатегории
        $laptops = Category::create(['name' => 'Ноутбуки', 'slug' => 'laptops', 'sort_order' => 1]);
        $gaming = Category::create(['parent_id' => $laptops->id, 'name' => 'Игровые ноутбуки', 'slug' => 'gaming-laptops', 'sort_order' => 1]);
        $work = Category::create(['parent_id' => $laptops->id, 'name' => 'Для работы и учёбы', 'slug' => 'work-laptops', 'sort_order' => 2]);
        $business = Category::create(['parent_id' => $laptops->id, 'name' => 'Бизнес-класс', 'slug' => 'business-laptops', 'sort_order' => 3]);

        $pcs = Category::create(['name' => 'Компьютеры', 'slug' => 'computers', 'sort_order' => 2]);
        Category::create(['parent_id' => $pcs->id, 'name' => 'Игровые ПК', 'slug' => 'gaming-pcs', 'sort_order' => 1]);
        Category::create(['parent_id' => $pcs->id, 'name' => 'Офисные ПК', 'slug' => 'office-pcs', 'sort_order' => 2]);

        $parts = Category::create(['name' => 'Комплектующие и запчасти', 'slug' => 'components', 'sort_order' => 3]);
        $ramCat = Category::create(['parent_id' => $parts->id, 'name' => 'Оперативная память', 'slug' => 'ram', 'sort_order' => 1]);
        $ssdCat = Category::create(['parent_id' => $parts->id, 'name' => 'SSD и HDD', 'slug' => 'storage', 'sort_order' => 2]);

        // 4. Атрибуты и справочники вариантов
        $brand = Attribute::create(['name' => 'Бренд', 'slug' => 'brand', 'type' => 'select', 'sort_order' => 1]);
        foreach (['Lenovo', 'HP', 'Dell', 'ASUS', 'Apple', 'Kingston', 'Samsung'] as $i => $val) {
            AttributeOption::create(['attribute_id' => $brand->id, 'value' => $val, 'sort_order' => $i]);
        }

        $cpu = Attribute::create(['name' => 'Процессор', 'slug' => 'cpu', 'type' => 'select', 'sort_order' => 2]);
        foreach (['Intel Core i5', 'Intel Core i7', 'AMD Ryzen 5', 'Apple M1'] as $i => $val) {
            AttributeOption::create(['attribute_id' => $cpu->id, 'value' => $val, 'sort_order' => $i]);
        }

        $ram = Attribute::create(['name' => 'Объём ОЗУ', 'slug' => 'ram-size', 'type' => 'number', 'unit' => 'ГБ', 'sort_order' => 3]);
        $storage = Attribute::create(['name' => 'Накопитель', 'slug' => 'storage-size', 'type' => 'number', 'unit' => 'ГБ', 'sort_order' => 4]);
        $screen = Attribute::create(['name' => 'Диагональ экрана', 'slug' => 'screen-size', 'type' => 'number', 'unit' => '"', 'sort_order' => 5]);

        $cond = Attribute::create(['name' => 'Состояние', 'slug' => 'condition', 'type' => 'select', 'sort_order' => 6]);
        foreach (['Как новый', 'Отличное', 'Хорошее'] as $i => $val) {
            AttributeOption::create(['attribute_id' => $cond->id, 'value' => $val, 'sort_order' => $i]);
        }

        $backlight = Attribute::create(['name' => 'Подсветка клавиатуры', 'slug' => 'keyboard-backlight', 'type' => 'boolean', 'sort_order' => 7]);

        // Привязка атрибутов к категориям
        foreach ([$laptops, $gaming, $work, $business] as $cat) {
            $cat->attributes()->sync([$brand->id, $cpu->id, $ram->id, $storage->id, $screen->id, $cond->id, $backlight->id]);
        }

        $ramCat->attributes()->sync([$brand->id, $ram->id, $cond->id]);
        $ssdCat->attributes()->sync([$brand->id, $storage->id, $cond->id]);
    }
}

<?php

namespace Database\Seeders;

use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::firstOrCreate(
            ['email' => 'owner@raaflorist.id'],
            ['name' => 'Nadia Rahmawati', 'password' => 'password', 'role' => 'owner']
        );

        User::firstOrCreate(
            ['email' => 'florist@raaflorist.id'],
            ['name' => 'Dimas Pratama', 'password' => 'password', 'role' => 'florist']
        );

        $materials = [
            ['name' => 'Mawar Merah Holland Super', 'category' => 'flower', 'unit' => 'tangkai', 'stock' => 12, 'min_stock' => 50, 'cost_price' => 6500],
            ['name' => 'Hydrangea Biru Premium', 'category' => 'flower', 'unit' => 'tangkai', 'stock' => 18, 'min_stock' => 15, 'cost_price' => 32000],
            ['name' => 'Mawar Putih Avalanche', 'category' => 'flower', 'unit' => 'tangkai', 'stock' => 65, 'min_stock' => 40, 'cost_price' => 7000],
            ['name' => 'Bunga Matahari Lokal Bandung', 'category' => 'flower', 'unit' => 'tangkai', 'stock' => 28, 'min_stock' => 20, 'cost_price' => 9500],
            ['name' => 'Wrapping Korea Waterproof Matte Sage', 'category' => 'wrapping', 'unit' => 'lembar', 'stock' => 4, 'min_stock' => 25, 'cost_price' => 4200],
            ['name' => 'Cellophane Transparan Gold Line', 'category' => 'wrapping', 'unit' => 'lembar', 'stock' => 42, 'min_stock' => 20, 'cost_price' => 5000],
            ['name' => 'Pita Satin Dusty Rose 2.5cm', 'category' => 'ribbon', 'unit' => 'roll', 'stock' => 1, 'min_stock' => 5, 'cost_price' => 16500],
            ['name' => 'Floral Foam Oasis Basah Hijau', 'category' => 'accessory', 'unit' => 'blok', 'stock' => 3, 'min_stock' => 15, 'cost_price' => 11000],
            ['name' => 'Kartu Ucapan Raaflorist Gold Foil', 'category' => 'other', 'unit' => 'pcs', 'stock' => 180, 'min_stock' => 50, 'cost_price' => 1500],
        ];

        foreach ($materials as $material) {
            Material::firstOrCreate(['name' => $material['name']], $material);
        }

        $products = [
            ['code' => 'BQT-ELY-04', 'name' => 'Elysian Pastel Hydrangea & Rose', 'selling_price' => 650000, 'is_ready_stock' => true],
            ['code' => 'BQT-CRM-02', 'name' => 'Crimson Velvet Grand Rose', 'selling_price' => 890000, 'is_ready_stock' => true],
            ['code' => 'BQT-SNF-01', 'name' => 'Rustic Sunflower & Baby Breath', 'selling_price' => 420000, 'is_ready_stock' => true],
            ['code' => 'BQT-PEO-07', 'name' => 'Blushing Peony Deluxe Box', 'selling_price' => 1250000, 'is_ready_stock' => false],
        ];

        foreach ($products as $product) {
            Product::firstOrCreate(['code' => $product['code']], $product);
        }

        $this->call(ProductCatalogSeeder::class);

        if (Order::count() > 0) {
            return;
        }

        $elysian = Product::where('code', 'BQT-ELY-04')->first();
        $crimson = Product::where('code', 'BQT-CRM-02')->first();

        $mHydrangea = Material::where('name', 'Hydrangea Biru Premium')->first();
        $mRose = Material::where('name', 'Mawar Putih Avalanche')->first();
        $mWrap = Material::where('name', 'Wrapping Korea Waterproof Matte Sage')->first();
        $mRibbon = Material::where('name', 'Pita Satin Dusty Rose 2.5cm')->first();
        $mCard = Material::where('name', 'Kartu Ucapan Raaflorist Gold Foil')->first();

        $this->seedOrder($owner, [
            'order_number' => 'ORD-' . now()->format('Ymd') . '-0001',
            'customer_name' => 'Adinda Saraswati',
            'customer_phone' => '0812-8899-2311',
            'delivery_date' => now()->addDay()->setTime(14, 0),
            'greeting_card_text' => 'Happy Birthday my dearest Sarah! May your days bloom with joy.',
            'status' => 'pending',
            'product' => $elysian,
            'lines' => [
                ['material' => $mHydrangea, 'qty' => 2, 'main' => true],
                ['material' => $mRose, 'qty' => 5, 'main' => false],
                ['material' => $mWrap, 'qty' => 2, 'main' => false],
                ['material' => $mRibbon, 'qty' => 1, 'main' => false],
                ['material' => $mCard, 'qty' => 1, 'main' => false],
            ],
        ]);

        $this->seedOrder($owner, [
            'order_number' => 'ORD-' . now()->format('Ymd') . '-0002',
            'customer_name' => 'Budi Prasetyo',
            'customer_phone' => '0817-2211-9080',
            'delivery_date' => now()->addHours(5),
            'greeting_card_text' => null,
            'status' => 'confirmed',
            'product' => $crimson,
            'lines' => [
                ['material' => Material::where('name', 'Mawar Merah Holland Super')->first(), 'qty' => 12, 'main' => true],
                ['material' => $mWrap, 'qty' => 3, 'main' => false],
                ['material' => $mRibbon, 'qty' => 1, 'main' => false],
            ],
        ]);
    }

    protected function seedOrder(User $creator, array $payload): void
    {
        $subtotalMain = $payload['product']->selling_price;

        $order = Order::create([
            'order_number' => $payload['order_number'],
            'customer_name' => $payload['customer_name'],
            'customer_phone' => $payload['customer_phone'],
            'delivery_date' => $payload['delivery_date'],
            'greeting_card_text' => $payload['greeting_card_text'],
            'status' => 'pending', // confirm() di bawah yang memotong stok & mengubah status
            'total_amount' => $subtotalMain,
            'created_by' => $creator->id,
        ]);

        foreach ($payload['lines'] as $line) {
            $order->details()->create([
                'product_id' => $payload['product']->id,
                'material_id' => $line['material']->id,
                'quantity_product' => 1,
                'material_quantity_used' => $line['qty'],
                'unit_price' => $line['main'] ? $subtotalMain : 0,
                'subtotal' => $line['main'] ? $subtotalMain : 0,
                'custom_notes' => null,
                'is_main' => $line['main'],
            ]);
        }

        if ($payload['status'] === 'confirmed') {
            app(OrderService::class)->confirm($order);
        }
    }
}

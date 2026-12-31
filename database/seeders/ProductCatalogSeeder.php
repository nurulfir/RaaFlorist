<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Aman dijalankan berulang: produk yang sudah ada (termasuk harga yang
 * diubah owner) tidak ditimpa; hanya kategori/foto yang masih kosong yang diisi.
 *
 * php artisan db:seed --class=ProductCatalogSeeder
 */
class ProductCatalogSeeder extends Seeder
{
    /** Ditandai "pre order" pada katalog. */
    private const PRE_ORDER = ['KTL-14-7'];

    /** Varian per ukuran memakai satu foto perwakilan per seri. */
    private const SERIES_IMAGES = [
        'STN' => 'seri-satin.jpg',
        'KRW' => 'seri-kriwil.jpg',
        'ART' => 'seri-artificial.jpg',
        'MNY' => 'seri-money.jpg',
    ];

    public function run(): void
    {
        foreach (require database_path('data/katalog.php') as $code => [$name, $price, $category]) {
            $image = str_starts_with($code, 'KTL-')
                ? strtolower($code) . '.jpg'
                : self::SERIES_IMAGES[substr($code, 0, 3)] ?? null;

            $product = Product::firstOrCreate(['code' => $code], [
                'name' => $name,
                'selling_price' => $price,
                'is_ready_stock' => ! in_array($code, self::PRE_ORDER, true),
                'category' => $category,
                'image' => $image,
            ]);

            // Produk dari seeder versi lama belum punya kategori & foto.
            $product->category ??= $category;
            $product->image ??= $image;
            $product->save();
        }
    }
}

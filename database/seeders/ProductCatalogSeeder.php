<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Aman dijalankan berulang: produk yang sudah ada (termasuk harga yang
 * diubah owner) tidak ditimpa.
 *
 * php artisan db:seed --class=ProductCatalogSeeder
 */
class ProductCatalogSeeder extends Seeder
{
    /** Ditandai "pre order" pada katalog. */
    private const PRE_ORDER = ['KTL-14-7'];

    public function run(): void
    {
        foreach (require database_path('data/katalog.php') as $code => [$name, $price]) {
            Product::firstOrCreate(['code' => $code], [
                'name' => $name,
                'selling_price' => $price,
                'is_ready_stock' => ! in_array($code, self::PRE_ORDER, true),
            ]);
        }
    }
}

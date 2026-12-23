<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category', 50);
            $table->string('unit', 50);
            $table->decimal('stock', 10, 2)->default(0);
            $table->decimal('min_stock', 10, 2)->default(5);
            $table->decimal('cost_price', 12, 2);
            $table->timestamps();

            $table->index('category');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE materials ADD CONSTRAINT materials_category_check CHECK (category IN ('flower','wrapping','ribbon','accessory','other'))");
            DB::statement('ALTER TABLE materials ADD CONSTRAINT materials_stock_check CHECK (stock >= 0)');
            DB::statement('ALTER TABLE materials ADD CONSTRAINT materials_cost_price_check CHECK (cost_price >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};

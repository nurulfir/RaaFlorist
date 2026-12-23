<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('material_id');
            $table->integer('quantity_product')->default(1);
            $table->decimal('material_quantity_used', 10, 2);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('subtotal', 12, 2);
            $table->text('custom_notes')->nullable();
            $table->boolean('is_main')->default(false);

            $table->index('order_id', 'idx_order_details_order_id');
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->nullOnDelete();
            $table->foreign('material_id')->references('id')->on('materials')->restrictOnDelete();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE order_details ADD CONSTRAINT od_qty_product_check CHECK (quantity_product >= 1)');
            DB::statement('ALTER TABLE order_details ADD CONSTRAINT od_material_qty_check CHECK (material_quantity_used > 0)');
            DB::statement('ALTER TABLE order_details ADD CONSTRAINT od_unit_price_check CHECK (unit_price >= 0)');
            DB::statement('ALTER TABLE order_details ADD CONSTRAINT od_subtotal_check CHECK (subtotal >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_details');
    }
};

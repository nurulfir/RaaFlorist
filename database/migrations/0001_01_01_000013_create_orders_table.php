<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 100)->unique();
            $table->string('customer_name');
            $table->string('customer_phone', 50)->nullable();
            $table->timestampTz('delivery_date');
            $table->text('greeting_card_text')->nullable();
            $table->string('status', 50)->default('pending');
            $table->decimal('total_amount', 12, 2);
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->index(['status', 'delivery_date'], 'idx_orders_status_delivery');
            $table->foreign('created_by')->references('id')->on('users')->restrictOnDelete();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status IN ('pending','confirmed','in_assembly','ready','completed','cancelled'))");
            DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_total_check CHECK (total_amount >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

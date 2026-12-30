<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Order;
use Tests\TestCase;

/**
 * FR-04 — Input Pesanan & Detail Pesanan
 * FR-05 — Auto Stock Deduction
 */
class OrderTest extends TestCase
{
    public function test_tc_04_01_pesanan_multi_bahan_total_sama_dengan_sum_subtotal(): void
    {
        $owner = $this->makeOwner();
        [$m1, $m2, $m3] = [
            $this->makeMaterial(['name' => 'Hydrangea Biru Premium', 'cost_price' => 32000]),
            $this->makeMaterial(['name' => 'Mawar Putih Avalanche', 'cost_price' => 7000]),
            $this->makeMaterial(['name' => 'Wrapping Korea Matte Sage', 'category' => 'wrapping', 'unit' => 'lembar', 'cost_price' => 4200]),
        ];
        $product = $this->makeProduct();

        $payload = $this->orderPayload([
            'details' => [
                ['product_id' => $product->id, 'quantity_product' => 1, 'unit_price' => 650000, 'material_id' => $m1->id, 'material_quantity_used' => 2, 'is_main' => 1, 'custom_notes' => ''],
                ['product_id' => $product->id, 'quantity_product' => 1, 'unit_price' => 0, 'material_id' => $m2->id, 'material_quantity_used' => 5, 'is_main' => 0, 'custom_notes' => ''],
                ['product_id' => $product->id, 'quantity_product' => 1, 'unit_price' => 0, 'material_id' => $m3->id, 'material_quantity_used' => 2, 'is_main' => 0, 'custom_notes' => ''],
            ],
        ]);

        $this->actingAs($owner)->post('/orders', $payload)->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame(3, $order->details()->count());
        $this->assertSame(650000.0, (float) $order->total_amount);

        $sumSubtotal = (float) $order->details()->sum('subtotal');
        $this->assertEqualsWithDelta($sumSubtotal, (float) $order->total_amount, 0.01);
        $this->assertSame('pending', $order->status);
    }

    public function test_tc_04_02_validasi_negatif_tanpa_tanggal_pengiriman_ditolak(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial();

        $payload = $this->orderPayload(['delivery_date' => null]);
        $payload['details'][0]['material_id'] = $material->id;

        $response = $this->actingAs($owner)->from('/orders/create')->post('/orders', $payload);

        $response->assertRedirect('/orders/create');
        $response->assertSessionHasErrors('delivery_date');
        $this->assertSame(0, Order::count());
    }

    public function test_tc_04_03_nomor_pesanan_format_ordininal_unik(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial();

        $payload = $this->orderPayload();
        $payload['details'][0]['material_id'] = $material->id;

        $this->actingAs($owner)->post('/orders', $payload);
        $this->actingAs($owner)->post('/orders', $payload);

        $numbers = Order::orderBy('id')->pluck('order_number')->all();
        $this->assertCount(2, $numbers);
        $this->assertMatchesRegularExpression('/^ORD-\d{8}-\d{4}$/', $numbers[0]);
        $this->assertNotSame($numbers[0], $numbers[1]);
    }

    public function test_tc_05_01_konfirmasi_pesanan_memotong_stok_bahan_baku(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial(['stock' => 50]);
        $product = $this->makeProduct();

        $payload = $this->orderPayload([
            'details' => [
                ['product_id' => $product->id, 'quantity_product' => 1, 'unit_price' => 650000, 'material_id' => $material->id, 'material_quantity_used' => 7, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]);

        $this->actingAs($owner)->post('/orders', $payload)->assertRedirect();
        $order = Order::firstOrFail();

        // Stok belum dipotong selama masih draft/pending
        $this->assertEqualsWithDelta(50.0, (float) $material->fresh()->stock, 0.01);

        $this->actingAs($owner)->post("/orders/{$order->id}/confirm")->assertRedirect();

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertEqualsWithDelta(43.0, (float) $material->fresh()->stock, 0.01);
    }

    public function test_tc_05_02_stok_tidak_mencukupi_pemblokiran_konfirmasi(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial(['stock' => 5, 'name' => 'Mawar Merah Holland']);
        $product = $this->makeProduct();

        $payload = $this->orderPayload([
            'details' => [
                ['product_id' => $product->id, 'quantity_product' => 1, 'unit_price' => 650000, 'material_id' => $material->id, 'material_quantity_used' => 6, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]);

        $this->actingAs($owner)->post('/orders', $payload);
        $order = Order::firstOrFail();

        $response = $this->actingAs($owner)->post("/orders/{$order->id}/confirm");

        $response->assertSessionHasErrors('status');
        $this->assertSame('pending', $order->fresh()->status, 'Status tidak boleh berubah saat stok kurang');
        $this->assertEqualsWithDelta(5.0, (float) $material->fresh()->stock, 0.01, 'Stok tidak boleh dipotong saat gagal');
    }

    public function test_tc_05_03_nilai_batas_stok_tepat_sama_dengan_kebutuhan_jadi_nol(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial(['stock' => 6, 'min_stock' => 5]);
        $product = $this->makeProduct();

        $payload = $this->orderPayload([
            'details' => [
                ['product_id' => $product->id, 'quantity_product' => 1, 'unit_price' => 650000, 'material_id' => $material->id, 'material_quantity_used' => 6, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]);

        $this->actingAs($owner)->post('/orders', $payload);
        $order = Order::firstOrFail();

        $this->actingAs($owner)->post("/orders/{$order->id}/confirm")->assertRedirect();

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertEqualsWithDelta(0.0, (float) $material->fresh()->stock, 0.01);
        $this->assertTrue($material->fresh()->isLowStock());
    }

    public function test_tc_05_04_konfirmasi_ganda_tidak_memotong_stok_dua_kali(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial(['stock' => 50]);
        $product = $this->makeProduct();

        $payload = $this->orderPayload([
            'details' => [
                ['product_id' => $product->id, 'quantity_product' => 1, 'unit_price' => 650000, 'material_id' => $material->id, 'material_quantity_used' => 10, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]);

        $this->actingAs($owner)->post('/orders', $payload);
        $order = Order::firstOrFail();

        $this->actingAs($owner)->post("/orders/{$order->id}/confirm");
        $this->actingAs($owner)->post("/orders/{$order->id}/confirm");

        $this->assertEqualsWithDelta(40.0, (float) $material->fresh()->stock, 0.01);
    }

    public function test_tc_05_05_florist_ditolak_mengonfirmasi_pembayaran(): void
    {
        $florist = $this->makeFlorist();
        $material = $this->makeMaterial();
        $payload = $this->orderPayload();
        $payload['details'][0]['material_id'] = $material->id;

        $owner = $this->makeOwner(['email' => 'owner2@raaflorist.id']);
        $this->actingAs($owner)->post('/orders', $payload);
        $order = Order::firstOrFail();

        $this->actingAs($florist)->post("/orders/{$order->id}/confirm")->assertForbidden();
        $this->assertSame('pending', $order->fresh()->status);
    }
}

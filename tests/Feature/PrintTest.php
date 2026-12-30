<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Tests\TestCase;

/**
 * FR-07 — Cetak Dokumen (Invoice & Kartu Ucapan)
 */
class PrintTest extends TestCase
{
    protected function makeOrder(?User $owner = null): Order
    {
        $owner ??= $this->makeOwner();
        $material = $this->makeMaterial();
        $product = $this->makeProduct();

        $payload = $this->orderPayload([
            'greeting_card_text' => 'Happy 27th Birthday my dearest Sarah!',
            'details' => [
                ['product_id' => $product->id, 'quantity_product' => 1, 'unit_price' => 650000, 'material_id' => $material->id, 'material_quantity_used' => 5, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]);

        $this->actingAs($owner)->post('/orders', $payload);

        return Order::firstOrFail();
    }

    public function test_tc_07_01_invoice_memuat_nomor_pesanan_dan_total(): void
    {
        $owner = $this->makeOwner();
        $order = $this->makeOrder($owner);

        $response = $this->actingAs($owner)->get("/print/{$order->id}/invoice");

        $response->assertOk();
        $response->assertSee($order->order_number);
        $response->assertSee('INV/');
        $response->assertSee($this->rupiah($order->total_amount));
        $response->assertSee('Adinda Saraswati');
    }

    public function test_tc_07_02_kartu_ucapan_memuat_teks_pesan_pelanggan(): void
    {
        $owner = $this->makeOwner();
        $order = $this->makeOrder($owner);

        $response = $this->actingAs($owner)->get("/print/{$order->id}/card");

        $response->assertOk();
        $response->assertSee('Happy 27th Birthday my dearest Sarah!');
        $response->assertSee($order->order_number);
    }

    public function test_tc_07_03_florist_ditolak_mencetak_dokumen_finansial(): void
    {
        $order = $this->makeOrder();
        $florist = $this->makeFlorist();

        $this->actingAs($florist)->get("/print/{$order->id}/invoice")->assertForbidden();
        $this->actingAs($florist)->get("/print/{$order->id}/card")->assertForbidden();
        $this->actingAs($florist)->get('/documents')->assertForbidden();
    }

    public function test_tc_07_04_halaman_dokumen_mencantumkan_daftar_pesanan(): void
    {
        $owner = $this->makeOwner();
        $order = $this->makeOrder($owner);

        $this->actingAs($owner)
            ->get('/documents')
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Dokumen Cetak');
    }
}

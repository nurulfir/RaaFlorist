<?php

namespace Tests\Feature;

use App\Models\Order;
use Tests\TestCase;

/**
 * FR-06 — Papan Produksi Florist
 */
class ProductionTest extends TestCase
{
    protected function seedBoard(): array
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial(['stock' => 500]);

        // Jadwal paling dekat -> harus tampil paling awal di kolom Dikonfirmasi
        $this->actingAs($owner)->post('/orders', $this->orderPayload([
            'customer_name' => 'Pelanggan Jadwal Awal',
            'delivery_date' => now()->addHours(3)->format('Y-m-d\TH:i'),
            'details' => [
                ['product_id' => null, 'quantity_product' => 1, 'unit_price' => 400000, 'material_id' => $material->id, 'material_quantity_used' => 3, 'is_main' => 1, 'custom_notes' => 'Jangan pakai baby breath kering'],
            ],
        ]));

        $this->actingAs($owner)->post('/orders', $this->orderPayload([
            'customer_name' => 'Pelanggan Jadwal Akhir',
            'delivery_date' => now()->addDay()->format('Y-m-d\TH:i'),
            'details' => [
                ['product_id' => null, 'quantity_product' => 1, 'unit_price' => 500000, 'material_id' => $material->id, 'material_quantity_used' => 4, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]));

        $orders = Order::orderBy('id')->get();
        foreach ($orders as $order) {
            $this->actingAs($owner)->post("/orders/{$order->id}/confirm");
        }

        // Satu pesanan pending yang tidak boleh muncul di papan produksi
        $this->actingAs($owner)->post('/orders', $this->orderPayload([
            'customer_name' => 'Pelanggan Belum Bayar',
            'delivery_date' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'details' => [
                ['product_id' => null, 'quantity_product' => 1, 'unit_price' => 300000, 'material_id' => $material->id, 'material_quantity_used' => 1, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]));

        return [$owner, $orders];
    }

    public function test_tc_06_01_florist_melihat_antrean_confirmed_dan_in_assembly_urut_jadwal(): void
    {
        [$owner] = $this->seedBoard();
        $florist = $this->makeFlorist();

        $response = $this->actingAs($florist)->get('/production');
        $response->assertOk();
        $response->assertSee('Pelanggan Jadwal Awal');
        $response->assertSee('Pelanggan Jadwal Akhir');
        $response->assertDontSee('Pelanggan Belum Bayar');

        $content = $response->getContent();
        $posAwal = strpos($content, 'Pelanggan Jadwal Awal');
        $posAkhir = strpos($content, 'Pelanggan Jadwal Akhir');
        $this->assertNotFalse($posAwal);
        $this->assertNotFalse($posAkhir);
        $this->assertLessThan($posAkhir, $posAwal, 'Jadwal kirim terdekat harus tampil lebih dulu');

        $statuses = Order::pluck('status')->all();
        $this->assertContains('confirmed', $statuses);
        $this->assertContains('pending', $statuses);
    }

    public function test_tc_06_02_florist_memindahkan_in_assembly_ke_ready(): void
    {
        [$owner, $orders] = $this->seedBoard();
        $florist = $this->makeFlorist();

        $target = $orders->first();
        $this->actingAs($owner)->post("/orders/{$target->id}/status", ['status' => 'in_assembly']);
        $this->assertSame('in_assembly', $target->fresh()->status);

        $this->actingAs($florist)
            ->post("/production/{$target->id}/status", ['status' => 'ready'])
            ->assertRedirect();

        $this->assertSame('ready', $target->fresh()->status);
    }

    public function test_tc_06_03_florist_ditolak_memindahkan_status_sendiri_ke_in_assembly(): void
    {
        [$owner, $orders] = $this->seedBoard();
        $florist = $this->makeFlorist();

        $target = $orders->first();

        $this->actingAs($florist)
            ->post("/production/{$target->id}/status", ['status' => 'in_assembly'])
            ->assertForbidden();

        $this->assertSame('confirmed', $target->fresh()->status);
    }

    public function test_tc_06_04_florist_melaporkan_spoilage_mengurangi_stok(): void
    {
        $florist = $this->makeFlorist();
        $material = $this->makeMaterial(['stock' => 20, 'name' => 'Mawar Peach Juliet']);

        $this->actingAs($florist)->post('/production/spoilage', [
            'material_id' => $material->id,
            'quantity' => 3,
            'reason' => 'Batang patah di box',
        ])->assertRedirect();

        $this->assertEqualsWithDelta(17.0, (float) $material->fresh()->stock, 0.01);
    }

    public function test_tc_06_05_laporan_spoilage_diblokir_bila_stok_kurang(): void
    {
        $florist = $this->makeFlorist();
        $material = $this->makeMaterial(['stock' => 2]);

        $this->actingAs($florist)->post('/production/spoilage', [
            'material_id' => $material->id,
            'quantity' => 5,
            'reason' => 'Salah ambil',
        ])->assertSessionHasErrors('quantity');

        $this->assertEqualsWithDelta(2.0, (float) $material->fresh()->stock, 0.01);
    }
}

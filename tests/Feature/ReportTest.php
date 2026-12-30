<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Order;
use App\Models\User;
use Tests\TestCase;

/**
 * FR-08 — Laporan Penjualan & Laba Estimasi
 */
class ReportTest extends TestCase
{
    protected function makeOrderInPeriod(User $creator, float $price, array $materialSpecs, string $deliveryDate): Order
    {
        $details = [];
        foreach ($materialSpecs as $i => $spec) {
            $material = Material::create($spec['material']);
            $details[] = [
                'product_id' => null,
                'quantity_product' => 1,
                'unit_price' => $i === 0 ? $price : 0,
                'material_id' => $material->id,
                'material_quantity_used' => $spec['qty'],
                'is_main' => $i === 0 ? 1 : 0,
                'custom_notes' => '',
            ];
        }

        $payload = $this->orderPayload([
            'delivery_date' => $deliveryDate,
            'details' => $details,
        ]);

        $this->actingAs($creator)->post('/orders', $payload);

        return Order::latest('id')->firstOrFail();
    }

    public function test_tc_08_01_laporan_menghitung_omzet_hpp_dan_laba_kotor(): void
    {
        $owner = $this->makeOwner();

        $order = $this->makeOrderInPeriod($owner, 650000, [
            ['material' => ['name' => 'Mawar Putih Avalanche', 'category' => 'flower', 'unit' => 'tangkai', 'stock' => 100, 'min_stock' => 10, 'cost_price' => 7000], 'qty' => 5],
            ['material' => ['name' => 'Wrapping Korea Matte Sage', 'category' => 'wrapping', 'unit' => 'lembar', 'stock' => 100, 'min_stock' => 10, 'cost_price' => 4200], 'qty' => 2],
        ], now()->format('Y-m-d 10:00:00'));

        // HPP = (5 × 7.000) + (2 × 4.200) = 35.000 + 8.400 = 43.400
        // Laba kotor = 650.000 − 43.400 = 606.600
        $response = $this->actingAs($owner)->get('/reports?from='.now()->toDateString().'&to='.now()->toDateString());

        $response->assertOk();
        $response->assertSee($this->rupiah(650000));
        $response->assertSee($this->rupiah(43400));
        $response->assertSee($this->rupiah(606600));
        $response->assertSee($order->order_number);
    }

    public function test_tc_08_02_laporan_mengabaikan_pesanan_di_luar_rentang_tanggal(): void
    {
        $owner = $this->makeOwner();

        $inside = $this->makeOrderInPeriod($owner, 500000, [
            ['material' => ['name' => 'Bunga Matahari', 'category' => 'flower', 'unit' => 'tangkai', 'stock' => 50, 'min_stock' => 5, 'cost_price' => 9500], 'qty' => 4],
        ], now()->format('Y-m-d 09:00:00'));

        $this->makeOrderInPeriod($owner, 900000, [
            ['material' => ['name' => 'Lili Casablanca', 'category' => 'flower', 'unit' => 'tangkai', 'stock' => 50, 'min_stock' => 5, 'cost_price' => 15000], 'qty' => 6],
        ], now()->addDays(40)->format('Y-m-d 09:00:00'));

        $response = $this->actingAs($owner)
            ->get('/reports?from='.now()->toDateString().'&to='.now()->toDateString());

        $response->assertOk();
        $response->assertSee($this->rupiah(500000));
        $response->assertDontSee($this->rupiah(900000));
        $response->assertSee($inside->order_number);
    }

    public function test_tc_08_03_florist_ditolak_mengakses_laporan_keuangan(): void
    {
        $florist = $this->makeFlorist();

        $this->actingAs($florist)->get('/reports')->assertForbidden();
        $this->actingAs($florist)->get('/users')->assertForbidden();
        $this->actingAs($florist)->get('/materials/create')->assertForbidden();
    }

    public function test_tc_08_04_rentang_tanggal_kosong_memakai_default_bulan_berjalan(): void
    {
        $owner = $this->makeOwner();

        $this->actingAs($owner)->get('/reports')->assertOk()->assertSee('Total Pendapatan');
    }
}

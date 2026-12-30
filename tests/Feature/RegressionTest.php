<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use Database\Seeders\ProductCatalogSeeder;
use Tests\TestCase;

class RegressionTest extends TestCase
{
    public function test_format_jumlah_tanpa_koma_menggantung(): void
    {
        $this->assertSame('12', jumlah(12));
        $this->assertSame('100', jumlah(100));
        $this->assertSame('0', jumlah(0));
        $this->assertSame('12,5', jumlah(12.5));
        $this->assertSame('1.250,25', jumlah(1250.25));
    }

    public function test_hapus_bahan_yang_dipakai_memberi_pesan_bukan_error_500(): void
    {
        $order = $this->pendingOrder();
        $material = $order->details->first()->material;

        $this->from('/materials')->delete("/materials/{$material->id}")
            ->assertRedirect('/materials')
            ->assertSessionHasErrors('material');

        $this->assertModelExists($material);
    }

    public function test_salinan_pesanan_yang_usang_tidak_memotong_stok_dua_kali(): void
    {
        $order = $this->pendingOrder();
        $first = Order::find($order->id);
        $stale = Order::find($order->id);
        $service = app(OrderService::class);

        $service->confirm($first);
        $service->confirm($stale);
        $service->transition(Order::find($order->id), OrderStatus::InAssembly);

        $this->assertEqualsWithDelta(95.0, $order->details->first()->material->fresh()->stock, 0.01);
    }

    public function test_nomor_invoice_tetap_walau_dicetak_di_hari_lain(): void
    {
        $order = $this->pendingOrder();
        $number = 'INV/'.$order->created_at->format('Ymd').'/'.$order->order_number;

        $this->travel(3)->days();

        $this->get("/print/{$order->id}/invoice")->assertOk()->assertSee($number);
    }

    public function test_menu_florist_hanya_berisi_halaman_yang_boleh_dibuka(): void
    {
        $this->actingAs($this->makeFlorist())->get('/production')
            ->assertOk()
            ->assertDontSee(route('products.index'))
            ->assertDontSee(route('materials.index'))
            ->assertDontSee(route('orders.index'));
    }

    public function test_seluruh_halaman_owner_dapat_dirender(): void
    {
        $order = $this->pendingOrder();

        foreach (OrderStatus::cases() as $status) {
            $order->update(['status' => $status->value]);

            foreach (['/dashboard', '/orders', "/orders/{$order->id}", '/production', '/materials',
                '/products', '/reports', '/users', '/documents', "/print/{$order->id}/card"] as $url) {
                $this->get($url)->assertOk();
            }
        }
    }

    public function test_batal_setelah_konfirmasi_mengembalikan_stok_sekali(): void
    {
        $order = $this->pendingOrder();
        $material = $order->details->first()->material;

        $this->post("/orders/{$order->id}/confirm");
        $this->assertEqualsWithDelta(95.0, $material->fresh()->stock, 0.01);

        $this->post("/orders/{$order->id}/status", ['status' => 'cancelled']);
        $this->post("/orders/{$order->id}/status", ['status' => 'cancelled']);
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertEqualsWithDelta(100.0, $material->fresh()->stock, 0.01);
    }

    public function test_batal_dari_pending_tidak_menambah_stok(): void
    {
        $order = $this->pendingOrder();

        $this->post("/orders/{$order->id}/status", ['status' => 'cancelled']);
        $this->assertEqualsWithDelta(100.0, $order->details->first()->material->fresh()->stock, 0.01);
    }

    public function test_invoice_pelanggan_tidak_memuat_hpp(): void
    {
        $order = $this->pendingOrder();

        $this->get("/print/{$order->id}/invoice")->assertOk()->assertDontSee('HPP');
    }

    public function test_akun_demo_disembunyikan_di_production(): void
    {
        $this->get('/login')->assertSee('Akun demo');

        $this->app['env'] = 'production';
        $this->get('/login')->assertOk()->assertDontSee('Akun demo');
    }

    public function test_seeder_katalog_lengkap_dan_tidak_menimpa_harga_owner(): void
    {
        $this->seed(ProductCatalogSeeder::class);
        $this->assertSame(161, Product::count());
        $this->assertSame(161, Product::distinct()->count('name'));
        $this->assertSame(['KTL-14-7'], Product::where('is_ready_stock', false)->pluck('code')->all());

        Product::where('code', 'STN-06')->update(['selling_price' => 125000]);
        $this->seed(ProductCatalogSeeder::class);

        $this->assertSame(161, Product::count());
        $this->assertSame(125000.0, Product::where('code', 'STN-06')->value('selling_price'));

        $this->actingAs($this->makeOwner());
        $this->get('/orders/create')->assertOk()->assertSee('Setengah Lingkaran');
        $this->get('/products?page=17')->assertOk();
    }

    private function pendingOrder(): Order
    {
        $this->actingAs($this->makeOwner());
        $payload = $this->orderPayload();
        $payload['details'][0]['material_id'] = $this->makeMaterial()->id;
        $this->post('/orders', $payload)->assertSessionHasNoErrors();

        return Order::with('details.material')->firstOrFail();
    }
}

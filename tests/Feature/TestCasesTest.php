<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Eksekusi otomatis 15 test case di TEST_CASES.md.
 * Tiap test membuat datanya sendiri (tanpa seeder) supaya angka yang dicek pasti.
 */
class TestCasesTest extends TestCase
{
    use RefreshDatabase;

    protected function owner(): User
    {
        return User::factory()->create(['role' => 'owner']);
    }

    protected function florist(): User
    {
        return User::factory()->create(['role' => 'florist']);
    }

    protected function tcPayload(array $details, string $action = 'confirm', string $customer = 'Test Customer'): array
    {
        return [
            'customer_name' => $customer,
            'customer_phone' => '081234567890',
            'delivery_date' => now()->addDay()->format('Y-m-d\TH:i'),
            'greeting_card_text' => '',
            'action' => $action,
            'details' => $details,
        ];
    }

    // TC-01: Login dengan Kredensial Valid (Owner)
    public function test_tc01_login_with_valid_credentials_as_owner(): void
    {
        $owner = User::factory()->create([
            'email' => 'owner@raaflorist.id',
            'password' => 'password',
            'role' => 'owner',
        ]);

        $response = $this->post('/login', [
            'email' => 'owner@raaflorist.id',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);
        $this->assertDatabaseHas('logins', ['user_id' => $owner->id]);
    }

    // TC-02: Login dengan Password Salah
    public function test_tc02_login_with_wrong_password(): void
    {
        $owner = User::factory()->create([
            'email' => 'owner@raaflorist.id',
            'password' => 'password',
            'role' => 'owner',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'owner@raaflorist.id',
            'password' => 'wrongpassword123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseMissing('logins', ['user_id' => $owner->id]);
    }

    // TC-03: Tambah Bahan Baku Baru (Kategori: Bunga)
    public function test_tc03_add_new_material_flower_category(): void
    {
        $response = $this->actingAs($this->owner())->post('/materials', [
            'name' => 'Mawar Merah Premium',
            'category' => 'flower',
            'stock' => 100,
            'unit' => 'tangkai',
            'cost_price' => 15000,
            'min_stock' => 20,
        ]);

        $response->assertRedirect(route('materials.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('materials', [
            'name' => 'Mawar Merah Premium',
            'category' => 'flower',
            'stock' => 100,
            'unit' => 'tangkai',
            'cost_price' => 15000,
        ]);
    }

    // TC-04: Validasi Stok Rendah pada Bahan Baku
    public function test_tc04_validate_low_stock_indicator(): void
    {
        $material = Material::factory()->create([
            'name' => 'Pita Satin',
            'min_stock' => 50,
            'stock' => 8,
        ]);

        $this->assertTrue($material->isLowStock());

        $response = $this->actingAs($this->owner())->get('/materials');
        $response->assertOk();
        $response->assertSee('Pita Satin');
        $response->assertSee('tag-rose');
        $response->assertViewHas('lowStockCount', 1);
    }

    // TC-05: Buat Pesanan Baru dengan Produk Katalog
    public function test_tc05_create_order_with_catalog_product(): void
    {
        $product = Product::factory()->create(['name' => 'Buket Anniversary Deluxe', 'selling_price' => 450000]);
        $mawar = Material::factory()->create(['name' => 'Mawar Merah', 'stock' => 50]);
        $babyBreath = Material::factory()->create(['name' => 'Baby Breath', 'stock' => 30]);

        $response = $this->actingAs($this->owner())->post('/orders', $this->tcPayload([
            ['product_id' => $product->id, 'quantity_product' => 1, 'unit_price' => 450000, 'material_id' => $mawar->id, 'material_quantity_used' => 10, 'is_main' => '1'],
            ['product_id' => $product->id, 'quantity_product' => 1, 'unit_price' => 450000, 'material_id' => $babyBreath->id, 'material_quantity_used' => 5, 'is_main' => '0'],
        ], 'confirm', 'Budi Santoso'));

        $order = Order::where('customer_name', 'Budi Santoso')->firstOrFail();

        $response->assertRedirect(route('orders.show', $order));
        $response->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $order->status);
        $this->assertEquals(450000, $order->total_amount);
        $this->assertTrue((bool) $order->details()->where('material_id', $mawar->id)->value('is_main'));
        $this->assertEquals(40, $mawar->fresh()->stock);
        $this->assertEquals(25, $babyBreath->fresh()->stock);
    }

    // TC-06: Buat Pesanan Custom (Tanpa Produk Katalog)
    public function test_tc06_create_custom_order_without_catalog(): void
    {
        $tulip = Material::factory()->create(['name' => 'Tulip Kuning', 'stock' => 50]);

        $response = $this->actingAs($this->owner())->post('/orders', $this->tcPayload([
            ['product_id' => '', 'quantity_product' => 1, 'unit_price' => 600000, 'material_id' => $tulip->id, 'material_quantity_used' => 15, 'is_main' => '1'],
        ], 'confirm', 'Siti Aminah'));

        $response->assertSessionHasNoErrors();
        $order = Order::where('customer_name', 'Siti Aminah')->firstOrFail();
        $this->assertNull($order->details->first()->product_id);
        $this->assertEquals(600000, $order->total_amount);
        $this->assertEquals(35, $tulip->fresh()->stock);
    }

    // TC-07: Validasi Stok Tidak Cukup Saat Konfirmasi Pesanan
    public function test_tc07_validate_insufficient_stock_on_order_confirmation(): void
    {
        $mawar = Material::factory()->create(['name' => 'Mawar Putih', 'stock' => 5]);

        $response = $this->actingAs($this->owner())->post('/orders', $this->tcPayload([
            ['product_id' => '', 'quantity_product' => 1, 'unit_price' => 300000, 'material_id' => $mawar->id, 'material_quantity_used' => 10, 'is_main' => '1'],
        ]));

        // Pesan error stok muncul dan stok tidak berubah
        $response->assertSessionHasErrors('details');
        $this->assertEquals(5, $mawar->fresh()->stock);

        // Expected (TEST_CASES.md): pesanan TIDAK tersimpan
        $this->assertDatabaseMissing('orders', ['customer_name' => 'Test Customer']);
    }

    // TC-08: Florist memindahkan status pesanan ke "Siap Kirim" (ready)
    public function test_tc08_florist_moves_order_to_ready(): void
    {
        $order = Order::factory()->create(['status' => 'in_assembly']);

        $response = $this->actingAs($this->florist())
            ->from(route('production.index'))
            ->post("/production/{$order->id}/status", ['status' => 'ready']);

        $response->assertRedirect(route('production.index'));
        $response->assertSessionHasNoErrors();
        $this->assertSame('ready', $order->fresh()->status);
    }

    // TC-09: Tambah Produk Katalog dengan Harga Jual
    public function test_tc09_add_product_to_catalog(): void
    {
        $owner = $this->owner();

        $response = $this->actingAs($owner)->post('/products', [
            'name' => 'Buket Wedding Premium',
            'code' => 'BWP-001',
            'selling_price' => 850000,
        ]);

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', ['code' => 'BWP-001', 'selling_price' => 850000]);

        $this->actingAs($owner)->get('/orders/create')->assertSee('Buket Wedding Premium');
    }

    // TC-10: Lihat Dashboard dengan Metrik Keuangan
    public function test_tc10_view_dashboard_with_financial_metrics(): void
    {
        Order::factory()->create(['status' => 'completed', 'total_amount' => 500000]);
        Order::factory()->create(['status' => 'cancelled', 'total_amount' => 200000]);

        $response = $this->actingAs($this->owner())->get('/dashboard');

        $response->assertOk();
        $response->assertViewHas('stats', fn ($stats) => $stats['total_orders'] === 2
            && (float) $stats['revenue'] === 500000.0);
    }

    // TC-11: Filter Pesanan Berdasarkan Status
    public function test_tc11_filter_orders_by_status(): void
    {
        $confirmed = Order::factory()->create(['status' => 'confirmed']);
        Order::factory()->create(['status' => 'ready']);
        Order::factory()->create(['status' => 'completed']);

        $response = $this->actingAs($this->owner())->get('/orders?status=confirmed');

        $response->assertOk();
        $response->assertViewHas('orders', fn ($orders) => $orders->count() === 1
            && $orders->first()->is($confirmed));
    }

    // TC-12: Cetak Invoice Pesanan
    public function test_tc12_print_order_invoice(): void
    {
        $order = Order::factory()->create(['customer_name' => 'Test Customer', 'total_amount' => 450000]);

        $response = $this->actingAs($this->owner())->get("/print/{$order->id}/invoice");

        $response->assertOk();
        $response->assertViewIs('print.invoice');
        $response->assertSee('Test Customer');
        $response->assertSee($order->order_number);
        $response->assertSee('450.000');
    }

    // TC-13: Cetak Kartu Ucapan
    public function test_tc13_print_greeting_card(): void
    {
        $order = Order::factory()->create([
            'greeting_card_text' => 'Happy Birthday my dearest friend! Wishing you all the best.',
        ]);

        $response = $this->actingAs($this->owner())->get("/print/{$order->id}/card");

        $response->assertOk();
        $response->assertViewIs('print.card');
        $response->assertSee('Happy Birthday my dearest friend!');
    }

    // TC-14: Lihat Laporan Keuangan (Omzet, HPP, Laba Kotor)
    public function test_tc14_view_financial_report(): void
    {
        $material = Material::factory()->create(['cost_price' => 5000]);
        $order = Order::factory()->create([
            'status' => 'completed',
            'total_amount' => 300000,
            'delivery_date' => now(),
        ]);
        $order->details()->create([
            'material_id' => $material->id,
            'material_quantity_used' => 10,
            'unit_price' => 300000,
            'subtotal' => 300000,
            'is_main' => true,
        ]);

        $response = $this->actingAs($this->owner())->get('/reports?'.http_build_query([
            'from' => now()->subDay()->toDateString(),
            'to' => now()->addDay()->toDateString(),
        ]));

        $response->assertOk();
        $response->assertViewHas('revenue', 300000.0);
        $response->assertViewHas('hpp', 50000.0);
        $response->assertViewHas('grossProfit', 250000.0);
    }

    // TC-15: Florist Tidak Bisa Akses Laporan
    public function test_tc15_florist_cannot_access_reports(): void
    {
        $this->actingAs($this->florist())->get('/reports')->assertForbidden();
    }
}

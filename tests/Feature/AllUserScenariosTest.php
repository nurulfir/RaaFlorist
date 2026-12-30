<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Skenario lengkap seluruh kemungkinan perilaku user terhadap routes/web.php:
 * tamu (belum login), owner, florist, plus edge case validasi & alur status.
 *
 * Penamaan: test_skenario_<peran>_<urut>_<deskripsi>
 */
class AllUserScenariosTest extends TestCase
{
    /** Rute yang wajib dilindungi untuk tamu. */
    protected function protectedGetRoutes(): array
    {
        return [
            '/dashboard',
            '/materials',
            '/materials/create',
            '/products',
            '/products/create',
            '/orders',
            '/orders/create',
            '/orders/1',
            '/reports',
            '/users',
            '/documents',
            '/production',
            '/print/1/invoice',
            '/print/1/card',
        ];
    }

    // =====================================================================
    // TAMU — belum login sama sekali
    // =====================================================================

    public function test_skenario_tamu_01_halaman_awal_mengarahkan_ke_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_skenario_tamu_02_halaman_login_dapat_dibuka(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk ke Akun');
    }

    public function test_skenario_tamu_03_seluruh_rute_lindungi_redirect_ke_login(): void
    {
        foreach ($this->protectedGetRoutes() as $url) {
            $this->get($url)->assertRedirect('/login', "GET {$url} harus redirect login untuk tamu");
        }

        $this->post('/logout')->assertRedirect('/login');
        $this->post('/orders', [])->assertRedirect('/login');
        $this->post('/materials', [])->assertRedirect('/login');
        $this->post('/production/spoilage', [])->assertRedirect('/login');
    }

    public function test_skenario_tamu_04_login_email_format_salah_ditolak(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'bukan-email',
            'password' => 'password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_skenario_tamu_05_login_kolom_kosong_ditolak(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => '',
            'password' => '',
        ]);

        $response->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_skenario_tamu_06_login_email_tak_terdaftar_ditolak(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'tidakada@raaflorist.id',
            'password' => 'password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_skenario_tamu_07_login_dengan_opsi_ingat_saya(): void
    {
        $owner = $this->makeOwner();

        $response = $this->post('/login', [
            'email' => $owner->email,
            'password' => 'password',
            'remember' => '1',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($owner);

        $rememberCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => str_starts_with($cookie->getName(), 'remember_web_'));
        $this->assertNotNull($rememberCookie, 'Cookie remember harus terkirim saat centang Ingat saya');
    }

    // =====================================================================
    // OWNER — autentikasi & dashboard
    // =====================================================================

    public function test_skenario_owner_01_logout_lalu_sesi_tidak_berlaku_lagi(): void
    {
        $owner = $this->makeOwner();
        $this->actingAs($owner)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_skenario_owner_02_membuka_login_saatsudah_masuk_diarahkan_ke_dashboard(): void
    {
        $owner = $this->makeOwner();

        $this->actingAs($owner)->get('/login')->assertRedirect('/dashboard');
    }

    public function test_skenario_owner_03_dashboard_mencerminkan_pesanan_baru(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial(['stock' => 100]);

        $this->actingAs($owner)->get('/dashboard')->assertOk();

        $this->actingAs($owner)->post('/orders', $this->orderPayload([
            'details' => [
                ['product_id' => null, 'quantity_product' => 1, 'unit_price' => 250000, 'material_id' => $material->id, 'material_quantity_used' => 1, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]))->assertRedirect();

        $this->actingAs($owner)->get('/dashboard')
            ->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['total_orders'] === 1,
                'Dashboard harus langsung menampilkan pesanan yang baru dibuat');
    }

    public function test_skenario_owner_04_owner_juga_dapat_membuka_papan_produksi(): void
    {
        $owner = $this->makeOwner();

        $this->actingAs($owner)->get('/production')->assertOk();
    }

    // =====================================================================
    // OWNER — bahan baku (CRUD + filter + cari)
    // =====================================================================

    public function test_skenario_owner_05_indeks_bahan_tampil_beserta_ringkasan(): void
    {
        $owner = $this->makeOwner();
        $this->makeMaterial(['name' => 'Mawar Merah Holland', 'stock' => 12, 'min_stock' => 50, 'cost_price' => 6500]);

        $this->actingAs($owner)->get('/materials')
            ->assertOk()
            ->assertSee('Mawar Merah Holland')
            ->assertViewHas('lowStockCount', 1)
            ->assertViewHas('totalValue', fn ($value) => (float) $value === (float) (12 * 6500));
    }

    public function test_skenario_owner_06_filter_status_kritis_hanya_stok_di_bawah_minimum(): void
    {
        $owner = $this->makeOwner();
        $kritis = $this->makeMaterial(['name' => 'Pita Kritis', 'stock' => 2, 'min_stock' => 10]);
        $aman = $this->makeMaterial(['name' => 'Mawar Aman', 'stock' => 80, 'min_stock' => 10]);

        $this->actingAs($owner)->get('/materials?status=kritis')
            ->assertOk()
            ->assertSee('Pita Kritis')
            ->assertDontSee('Mawar Aman');

        $this->actingAs($owner)->get('/materials?status=aman')
            ->assertOk()
            ->assertSee('Mawar Aman')
            ->assertDontSee('Pita Kritis');
    }

    public function test_skenario_owner_07_filter_kategori_bahan(): void
    {
        $owner = $this->makeOwner();
        $this->makeMaterial(['name' => 'Hydrangea Segar', 'category' => 'flower']);
        $this->makeMaterial(['name' => 'Pita Satin', 'category' => 'ribbon']);

        $this->actingAs($owner)->get('/materials?category=ribbon')
            ->assertOk()
            ->assertSee('Pita Satin')
            ->assertDontSee('Hydrangea Segar');
    }

    public function test_skenario_owner_08_pencarian_bahan_tidak_bergantung_huruf_besar(): void
    {
        $owner = $this->makeOwner();
        $this->makeMaterial(['name' => 'Baby Breath Putih']);

        $this->actingAs($owner)->get('/materials?q=baby')->assertOk()->assertSee('Baby Breath Putih');
        $this->actingAs($owner)->get('/materials?q=BABY')->assertOk()->assertSee('Baby Breath Putih');
        $this->actingAs($owner)->get('/materials?q=zzz-tidak-ada')->assertOk()->assertDontSee('Baby Breath Putih');
    }

    public function test_skenario_owner_09_form_tambah_bahan_terisi_default(): void
    {
        $owner = $this->makeOwner();

        $this->actingAs($owner)->get('/materials/create')
            ->assertOk()
            ->assertSee('flower')
            ->assertViewHas('material', fn ($material) => $material->category === 'flower');
    }

    public function test_skenario_owner_10_validasi_bahan_wajib_dan_kategori_legal(): void
    {
        $owner = $this->makeOwner();

        $this->actingAs($owner)->from('/materials/create')->post('/materials', [
            'name' => '',
            'category' => 'invalid-category',
            'unit' => '',
            'stock' => -5,
            'min_stock' => -1,
            'cost_price' => -100,
        ])->assertRedirect('/materials/create')
            ->assertSessionHasErrors(['name', 'category', 'unit', 'stock', 'min_stock', 'cost_price']);

        $this->assertDatabaseCount('materials', 0);
    }

    public function test_skenario_owner_11_edit_dan_perbarui_bahan(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial(['name' => 'Mawar Lama', 'stock' => 10]);

        $this->actingAs($owner)->get("/materials/{$material->id}/edit")
            ->assertOk()
            ->assertSee('Mawar Lama');

        $this->actingAs($owner)->put("/materials/{$material->id}", [
            'name' => 'Mawar Baru Premium',
            'category' => 'flower',
            'unit' => 'tangkai',
            'stock' => 75,
            'min_stock' => 20,
            'cost_price' => 8000,
        ])->assertRedirect(route('materials.index'));

        $this->assertDatabaseHas('materials', ['id' => $material->id, 'name' => 'Mawar Baru Premium', 'stock' => 75]);
    }

    public function test_skenario_owner_12_hapus_bahan_yang_tidak_dipakai(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial(['name' => 'Bahan Bekas']);

        $this->actingAs($owner)->delete("/materials/{$material->id}")
            ->assertRedirect(route('materials.index'));

        $this->assertDatabaseMissing('materials', ['id' => $material->id]);
    }

    public function test_skenario_owner_13_hapus_bahan_yang_masih_dipakai_pesanan_todo_data_intak(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial(['name' => 'Mawar Dipakai', 'stock' => 100]);
        $payload = $this->orderPayload([
            'details' => [
                ['product_id' => null, 'quantity_product' => 1, 'unit_price' => 100000, 'material_id' => $material->id, 'material_quantity_used' => 5, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]);
        $this->actingAs($owner)->post('/orders', $payload);
        $order = Order::firstOrFail();

        $this->actingAs($owner)->delete("/materials/{$material->id}");

        // Data intak: bahan & rincian pesanan tidak boleh hilang (FK restrictOnDelete)
        $this->assertDatabaseHas('materials', ['id' => $material->id]);
        $this->assertDatabaseHas('order_details', ['order_id' => $order->id, 'material_id' => $material->id]);
    }

    // =====================================================================
    // OWNER — produk katalog
    // =====================================================================

    public function test_skenario_owner_14_indeks_produk_dan_pencarian(): void
    {
        $owner = $this->makeOwner();
        $this->makeProduct(['code' => 'BQT-ELY-04', 'name' => 'Elysian Pastel']);
        $this->makeProduct(['code' => 'BQT-CRM-02', 'name' => 'Crimson Velvet']);

        $this->actingAs($owner)->get('/products')->assertOk()->assertSee('Elysian Pastel')->assertSee('Crimson Velvet');
        $this->actingAs($owner)->get('/products?q=elysian')->assertOk()->assertSee('Elysian Pastel')->assertDontSee('Crimson Velvet');
        $this->actingAs($owner)->get('/products?q=CRM-02')->assertOk()->assertSee('Crimson Velvet')->assertDontSee('Elysian Pastel');
    }

    public function test_skenario_owner_15_validasi_produk_harga_dan_sku(): void
    {
        $owner = $this->makeOwner();

        $this->actingAs($owner)->from('/products/create')->post('/products', [
            'code' => '',
            'name' => '',
            'selling_price' => -1000,
        ])->assertRedirect('/products/create')
            ->assertSessionHasErrors(['code', 'name', 'selling_price']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_skenario_owner_16_edit_produk_pertahankan_sku_sama(): void
    {
        $owner = $this->makeOwner();
        $product = $this->makeProduct(['code' => 'BQT-001', 'name' => 'Nama Lama']);

        $this->actingAs($owner)->put("/products/{$product->id}", [
            'code' => 'BQT-001',
            'name' => 'Nama Baru',
            'selling_price' => 750000,
            'is_ready_stock' => '1',
        ])->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'code' => 'BQT-001', 'name' => 'Nama Baru', 'selling_price' => 750000]);
    }

    public function test_skenario_owner_17_edit_produk_tak_boleh_pakai_sku_orang_lain(): void
    {
        $owner = $this->makeOwner();
        $this->makeProduct(['code' => 'BQT-DUP']);
        $product = $this->makeProduct(['code' => 'BQT-OWN', 'name' => 'Milik Sendiri']);

        $this->actingAs($owner)->from("/products/{$product->id}/edit")->put("/products/{$product->id}", [
            'code' => 'BQT-DUP',
            'name' => 'Milik Sendiri',
            'selling_price' => 100000,
            'is_ready_stock' => '1',
        ])->assertSessionHasErrors('code');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'code' => 'BQT-OWN']);
    }

    public function test_skenario_owner_18_hapus_produk_dipakai_pesanan_rincian_tetap_ada(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial();
        $product = $this->makeProduct();

        $this->actingAs($owner)->post('/orders', $this->orderPayload([
            'details' => [
                ['product_id' => $product->id, 'quantity_product' => 1, 'unit_price' => 650000, 'material_id' => $material->id, 'material_quantity_used' => 5, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]));
        $order = Order::firstOrFail();

        $this->actingAs($owner)->delete("/products/{$product->id}")
            ->assertRedirect(route('products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseHas('order_details', ['order_id' => $order->id, 'product_id' => null]);
    }

    // =====================================================================
    // OWNER — pesanan (pembuatan, pencarian, detail, alur status)
    // =====================================================================

    public function test_skenario_owner_19_form_buat_pesanan_memuat_produk_dan_bahan(): void
    {
        $owner = $this->makeOwner();
        $this->makeProduct(['name' => 'Buket Anniversary Deluxe']);
        $this->makeMaterial(['name' => 'Mawar Merah']);

        $this->actingAs($owner)->get('/orders/create')
            ->assertOk()
            ->assertSee('Buket Anniversary Deluxe')
            ->assertSee('Mawar Merah');
    }

    public function test_skenario_owner_20_pencarian_pesanan_berdasarkan_pelanggan_dan_nomor(): void
    {
        $owner = $this->makeOwner();
        Order::factory()->create(['customer_name' => 'Charlie Customer', 'order_number' => 'ORD-20261222-0001']);
        Order::factory()->create(['customer_name' => 'Diana Putri', 'order_number' => 'ORD-20990101-0777']);

        $this->actingAs($owner)->get('/orders?q=charlie')
            ->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->count() === 1 && $orders->first()->customer_name === 'Charlie Customer');

        $this->actingAs($owner)->get('/orders?q=ORD-2099')
            ->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->count() === 1 && $orders->first()->order_number === 'ORD-20990101-0777');
    }

    public function test_skenario_owner_21_filter_status_tidak_valid_diabaikan(): void
    {
        $owner = $this->makeOwner();
        Order::factory()->create(['status' => 'pending']);
        Order::factory()->create(['status' => 'completed']);

        $this->actingAs($owner)->get('/orders?status=hacked')
            ->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->count() === 2, 'Status tak dikenal harus diabaikan, semua tampil');
    }

    public function test_skenario_owner_22_halaman_2_daftar_pesanan(): void
    {
        $owner = $this->makeOwner();
        Order::factory()->count(11)->create(['status' => 'pending']);

        $this->actingAs($owner)->get('/orders?page=2')
            ->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->count() === 1 && $orders->currentPage() === 2);
    }

    public function test_skenario_owner_23_validasi_form_pesanan_lengkap(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial();

        // Nama pelanggan kosong
        $payload = $this->orderPayload(['customer_name' => '']);
        $payload['details'][0]['material_id'] = $material->id;
        $this->actingAs($owner)->from('/orders/create')->post('/orders', $payload)
            ->assertSessionHasErrors('customer_name');

        // Tanpa tanggal kirim
        $payload = $this->orderPayload(['delivery_date' => null]);
        $payload['details'][0]['material_id'] = $material->id;
        $this->actingAs($owner)->from('/orders/create')->post('/orders', $payload)
            ->assertSessionHasErrors('delivery_date');

        // Tanpa baris detail
        $payload = $this->orderPayload(['details' => []]);
        $this->actingAs($owner)->from('/orders/create')->post('/orders', $payload)
            ->assertSessionHasErrors('details');

        // Bahan tidak ada di database
        $payload = $this->orderPayload();
        $payload['details'][0]['material_id'] = 999999;
        $this->actingAs($owner)->from('/orders/create')->post('/orders', $payload)
            ->assertSessionHasErrors('details.0.material_id');

        // Qty bahan nol / negatif
        $payload = $this->orderPayload();
        $payload['details'][0]['material_id'] = $material->id;
        $payload['details'][0]['material_quantity_used'] = 0;
        $this->actingAs($owner)->from('/orders/create')->post('/orders', $payload)
            ->assertSessionHasErrors('details.0.material_quantity_used');

        // Aksi di luar draft/confirm
        $payload = $this->orderPayload(['action' => 'publish']);
        $payload['details'][0]['material_id'] = $material->id;
        $this->actingAs($owner)->from('/orders/create')->post('/orders', $payload)
            ->assertSessionHasErrors('action');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_skenario_owner_24_simpan_draft_tanpa_memotong_stok(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial(['stock' => 30]);

        $this->actingAs($owner)->post('/orders', $this->orderPayload([
            'action' => 'draft',
            'details' => [
                ['product_id' => null, 'quantity_product' => 1, 'unit_price' => 150000, 'material_id' => $material->id, 'material_quantity_used' => 5, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]))->assertSessionHas('success');

        $order = Order::firstOrFail();
        $this->assertSame('pending', $order->status);
        $this->assertEqualsWithDelta(30.0, (float) $material->fresh()->stock, 0.01);
    }

    public function test_skenario_owner_25_konfirmasi_langsung_dari_form_potong_stok(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial(['stock' => 30]);

        $this->actingAs($owner)->post('/orders', $this->orderPayload([
            'action' => 'confirm',
            'details' => [
                ['product_id' => null, 'quantity_product' => 1, 'unit_price' => 150000, 'material_id' => $material->id, 'material_quantity_used' => 5, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]))->assertSessionHas('success');

        $this->assertSame('confirmed', Order::firstOrFail()->status);
        $this->assertEqualsWithDelta(25.0, (float) $material->fresh()->stock, 0.01);
    }

    public function test_skenario_owner_26_jumlah_buket_banyak_gandakan_subtotal(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial(['stock' => 100]);

        $this->actingAs($owner)->post('/orders', $this->orderPayload([
            'details' => [
                ['product_id' => null, 'quantity_product' => 3, 'unit_price' => 200000, 'material_id' => $material->id, 'material_quantity_used' => 30, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]));

        $order = Order::firstOrFail();
        $this->assertSame(3, $order->details->first()->quantity_product);
        $this->assertEqualsWithDelta(600000.0, (float) $order->total_amount, 0.01, 'Subtotal utama = harga satuan × jumlah buket');
    }

    public function test_skenario_owner_27_detail_pesanan_tidak_ada_mengembalikan_404(): void
    {
        $owner = $this->makeOwner();

        $this->actingAs($owner)->get('/orders/999999')->assertNotFound();
    }

    public function test_skenario_owner_28_pesanan_batal_tidak_bisa_dikonfirmasi(): void
    {
        $owner = $this->makeOwner();
        $order = Order::factory()->create(['status' => 'cancelled']);

        $this->actingAs($owner)->from('/orders')->post("/orders/{$order->id}/confirm")
            ->assertRedirect('/orders')
            ->assertSessionHasErrors('status');

        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_skenario_owner_29_pending_ke_in_assembly_memotong_stok(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial(['stock' => 20]);
        $this->actingAs($owner)->post('/orders', $this->orderPayload([
            'details' => [
                ['product_id' => null, 'quantity_product' => 1, 'unit_price' => 100000, 'material_id' => $material->id, 'material_quantity_used' => 6, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]));
        $order = Order::firstOrFail();

        $this->actingAs($owner)->post("/orders/{$order->id}/status", ['status' => 'in_assembly'])
            ->assertSessionHas('success');

        $this->assertSame('in_assembly', $order->fresh()->status);
        $this->assertEqualsWithDelta(14.0, (float) $material->fresh()->stock, 0.01, 'Transisi pending→in_assembly wajib memotong stok');
    }

    public function test_skenario_owner_30_confirmed_ke_in_assembly_tidak_memotong_stok_ganda(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial(['stock' => 50]);
        $this->actingAs($owner)->post('/orders', $this->orderPayload([
            'action' => 'confirm',
            'details' => [
                ['product_id' => null, 'quantity_product' => 1, 'unit_price' => 100000, 'material_id' => $material->id, 'material_quantity_used' => 10, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]));
        $order = Order::firstOrFail();
        $this->assertEqualsWithDelta(40.0, (float) $material->fresh()->stock, 0.01);

        $this->actingAs($owner)->post("/orders/{$order->id}/status", ['status' => 'in_assembly'])
            ->assertSessionHas('success');

        $this->assertEqualsWithDelta(40.0, (float) $material->fresh()->stock, 0.01, 'Stok tidak boleh terpotong dua kali');
    }

    public function test_skenario_owner_31_alur_status_lengkap_sampai_selesai(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial(['stock' => 100]);
        $this->actingAs($owner)->post('/orders', $this->orderPayload([
            'action' => 'confirm',
            'details' => [
                ['product_id' => null, 'quantity_product' => 1, 'unit_price' => 100000, 'material_id' => $material->id, 'material_quantity_used' => 2, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]));
        $order = Order::firstOrFail();

        foreach (['in_assembly', 'ready', 'completed'] as $next) {
            $this->actingAs($owner)
                ->from('/orders')
                ->post("/orders/{$order->id}/status", ['status' => $next])
                ->assertSessionHasNoErrors("transisi ke {$next} harus diterima");
        }

        $this->assertSame('completed', $order->fresh()->status);
        $this->assertEqualsWithDelta(98.0, (float) $material->fresh()->stock, 0.01, 'Stok hanya dipotong sekali di awal');
    }

    public function test_skenario_owner_32_transisi_illegal_ditolak(): void
    {
        $owner = $this->makeOwner();

        // completed tidak boleh mundur ke ready
        $completed = Order::factory()->create(['status' => 'completed']);
        $this->actingAs($owner)->from('/orders')->post("/orders/{$completed->id}/status", ['status' => 'ready'])
            ->assertSessionHasErrors('status');
        $this->assertSame('completed', $completed->fresh()->status);

        // ready tidak boleh langsung dibatalkan
        $ready = Order::factory()->create(['status' => 'ready']);
        $this->actingAs($owner)->from('/orders')->post("/orders/{$ready->id}/status", ['status' => 'cancelled'])
            ->assertSessionHasErrors('status');
        $this->assertSame('ready', $ready->fresh()->status);

        // pending tidak boleh melompat ke completed
        $pending = Order::factory()->create(['status' => 'pending']);
        $this->actingAs($owner)->from('/orders')->post("/orders/{$pending->id}/status", ['status' => 'completed'])
            ->assertSessionHasErrors('status');
        $this->assertSame('pending', $pending->fresh()->status);
    }

    public function test_skenario_owner_33_status_nilai_sembarangan_ditolak_validasi(): void
    {
        $owner = $this->makeOwner();
        $order = Order::factory()->create(['status' => 'pending']);

        $this->actingAs($owner)->from('/orders')->post("/orders/{$order->id}/status", ['status' => 'hacked'])
            ->assertSessionHasErrors('status');

        $this->actingAs($owner)->from('/orders')->post("/orders/{$order->id}/status", [])
            ->assertSessionHasErrors('status');

        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_skenario_owner_34_pesanan_lewat_jadwal_tetap_bisa_dibuat(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial();

        $payload = $this->orderPayload([
            'delivery_date' => now()->subDays(2)->format('Y-m-d\TH:i'),
            'details' => [
                ['product_id' => null, 'quantity_product' => 1, 'unit_price' => 100000, 'material_id' => $material->id, 'material_quantity_used' => 1, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]);

        $this->actingAs($owner)->post('/orders', $payload)->assertSessionHasNoErrors();
        $this->assertSame(1, Order::count());
    }

    public function test_skenario_owner_35_total_pesanan_multi_item_sesuai_pratinjau_form(): void
    {
        $owner = $this->makeOwner();
        $materialA = $this->makeMaterial(['name' => 'Bahan A', 'stock' => 50]);
        $materialB = $this->makeMaterial(['name' => 'Bahan B', 'stock' => 50]);
        $materialC = $this->makeMaterial(['name' => 'Bahan C', 'stock' => 50]);

        // Meniru UI "Tambah Item": tiap grup punya baris pertama is_main=1
        // (lihat orders/create.blade.php → rows.forEach: add('is_main', i === 0 ? '1' : '0')).
        // Pratinjau form menjumlahkan harga × jumlah buket semua grup.
        $this->actingAs($owner)->post('/orders', $this->orderPayload([
            'details' => [
                ['product_id' => null, 'quantity_product' => 1, 'unit_price' => 100000, 'material_id' => $materialA->id, 'material_quantity_used' => 2, 'is_main' => 1, 'custom_notes' => ''],
                ['product_id' => null, 'quantity_product' => 1, 'unit_price' => 100000, 'material_id' => $materialC->id, 'material_quantity_used' => 1, 'is_main' => 0, 'custom_notes' => ''],
                ['product_id' => null, 'quantity_product' => 2, 'unit_price' => 200000, 'material_id' => $materialB->id, 'material_quantity_used' => 3, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]));

        $order = Order::firstOrFail();
        $this->assertEqualsWithDelta(
            500000.0,
            (float) $order->total_amount,
            0.01,
            'Total tersimpan harus sama dengan pratinjau form (100.000×1 + 200.000×2)'
        );
    }

    public function test_skenario_owner_36_bahan_kembar_pada_satu_pesanan_stok_tidak_boleh_negatif(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial(['name' => 'Mawar Kembar', 'stock' => 50]);

        // Dua baris memakai bahan yang sama, masing-masing 40 (total 80 > stok 50)
        $this->actingAs($owner)->post('/orders', $this->orderPayload([
            'action' => 'confirm',
            'details' => [
                ['product_id' => null, 'quantity_product' => 1, 'unit_price' => 100000, 'material_id' => $material->id, 'material_quantity_used' => 40, 'is_main' => 1, 'custom_notes' => ''],
                ['product_id' => null, 'quantity_product' => 1, 'unit_price' => 0, 'material_id' => $material->id, 'material_quantity_used' => 40, 'is_main' => 0, 'custom_notes' => ''],
            ],
        ]));

        $stock = (float) $material->fresh()->stock;
        $this->assertGreaterThanOrEqual(
            0.0,
            $stock,
            'Stok bahan tidak boleh menjadi negatif akibat pengecekan per-baris tanpa akumulasi'
        );
    }

    // =====================================================================
    // OWNER — laporan keuangan
    // =====================================================================

    public function test_skenario_owner_37_laporan_rentang_kustom_hitung_omzet_hpp_laba(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial(['cost_price' => 5000]);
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

        $this->actingAs($owner)->get('/reports?'.http_build_query([
            'from' => now()->subDay()->toDateString(),
            'to' => now()->addDay()->toDateString(),
        ]))->assertOk()
            ->assertViewHas('revenue', 300000.0)
            ->assertViewHas('hpp', 50000.0)
            ->assertViewHas('grossProfit', 250000.0)
            ->assertViewHas('margin', fn ($m) => abs($m - 83.3) < 0.1);
    }

    public function test_skenario_owner_38_laporan_kecualikan_pesanan_batal(): void
    {
        $owner = $this->makeOwner();

        Order::factory()->create(['status' => 'completed', 'total_amount' => 100000, 'delivery_date' => now()]);
        Order::factory()->create(['status' => 'cancelled', 'total_amount' => 999000, 'delivery_date' => now()]);
        Order::factory()->create(['status' => 'completed', 'total_amount' => 500000, 'delivery_date' => now()->addMonths(3)]);

        $this->actingAs($owner)->get('/reports?'.http_build_query([
            'from' => now()->subDay()->toDateString(),
            'to' => now()->addDay()->toDateString(),
        ]))->assertOk()
            ->assertViewHas('revenue', 100000.0, 'Hanya pesanan non-batal dalam rentang tanggal yang dihitung')
            ->assertViewHas('orderCount', 1);
    }

    public function test_skenario_owner_39_laporan_rentang_terbalik_tidak_error(): void
    {
        $owner = $this->makeOwner();
        Order::factory()->create(['status' => 'completed', 'total_amount' => 100000, 'delivery_date' => now()]);

        $this->actingAs($owner)->get('/reports?'.http_build_query([
            'from' => now()->addDays(10)->toDateString(),
            'to' => now()->toDateString(),
        ]))->assertOk()
            ->assertViewHas('revenue', 0.0)
            ->assertViewHas('orderCount', 0)
            ->assertViewHas('margin', 0);
    }

    // =====================================================================
    // OWNER — manajemen pengguna
    // =====================================================================

    public function test_skenario_owner_40_indeks_pengguna_tampilkan_akun_dan_log_login(): void
    {
        $owner = $this->makeOwner();
        $this->post('/login', ['email' => $owner->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($owner);

        $this->get('/users')
            ->assertOk()
            ->assertViewHas('users', fn ($users) => $users->count() === 1)
            ->assertViewHas('logins', fn ($logins) => $logins->count() >= 1);
    }

    public function test_skenario_owner_41_buat_akun_florist_baru_lalu_bisa_login(): void
    {
        $owner = $this->makeOwner();

        $this->actingAs($owner)->post('/users', [
            'name' => 'Florist Baru',
            'email' => 'baru@raaflorist.id',
            'password' => 'rahasia123',
            'role' => 'florist',
        ])->assertRedirect(route('users.index'));

        $user = User::where('email', 'baru@raaflorist.id')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $user->password), 'Password harus tersimpan ter-hash');
        $this->assertSame('florist', $user->role);

        // E2E: akun baru bisa login dan diarahkan ke papan produksi
        $this->post('/logout');
        $this->post('/login', ['email' => 'baru@raaflorist.id', 'password' => 'rahasia123'])
            ->assertRedirect('/production');
    }

    public function test_skenario_owner_42_validasi_pembuatan_pengguna(): void
    {
        $owner = $this->makeOwner();
        $this->makeOwner(['email' => 'duplikat@raaflorist.id']);

        // Email duplikat
        $this->actingAs($owner)->from('/users')->post('/users', [
            'name' => 'Duplikat',
            'email' => 'duplikat@raaflorist.id',
            'password' => 'password123',
            'role' => 'florist',
        ])->assertSessionHasErrors('email');

        // Password terlalu pendek
        $this->actingAs($owner)->from('/users')->post('/users', [
            'name' => 'Pendek',
            'email' => 'pendek@raaflorist.id',
            'password' => '12345',
            'role' => 'florist',
        ])->assertSessionHasErrors('password');

        // Role di luar owner/florist
        $this->actingAs($owner)->from('/users')->post('/users', [
            'name' => 'Asing',
            'email' => 'asing@raaflorist.id',
            'password' => 'password123',
            'role' => 'admin',
        ])->assertSessionHasErrors('role');

        // Email bukan format email
        $this->actingAs($owner)->from('/users')->post('/users', [
            'name' => 'Salah Format',
            'email' => 'bukan-email',
            'password' => 'password123',
            'role' => 'florist',
        ])->assertSessionHasErrors('email');

        // Dua user saja: owner pemanggil + owner duplikat yang sudah disiapkan; validasi gagal tidak membuat user
        $this->assertSame(2, User::count(), 'Validasi gagal tidak boleh membuat user baru');
    }

    // =====================================================================
    // OWNER — cetak dokumen
    // =====================================================================

    public function test_skenario_owner_43_cetak_pesanan_tidak_ada_404(): void
    {
        $owner = $this->makeOwner();

        $this->actingAs($owner)->get('/print/999999/invoice')->assertNotFound();
        $this->actingAs($owner)->get('/print/999999/card')->assertNotFound();
    }

    public function test_skenario_owner_44_kartu_ucapan_kosong_memakai_template_default(): void
    {
        $owner = $this->makeOwner();
        $order = Order::factory()->create(['greeting_card_text' => null]);

        $this->actingAs($owner)->get("/print/{$order->id}/card")
            ->assertOk()
            ->assertSee('With Gratitude');
    }

    // =====================================================================
    // FLORIST — papan produksi & batasan akses
    // =====================================================================

    public function test_skenario_florist_01_membuka_login_saat_sudah_masuk_diarahkan_ke_papan(): void
    {
        $florist = $this->makeFlorist();

        $this->actingAs($florist)->get('/login')->assertRedirect('/production');
    }

    public function test_skenario_florist_02_logout_lalu_kembali_ke_login(): void
    {
        $florist = $this->makeFlorist();

        $this->actingAs($florist)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->get('/production')->assertRedirect('/login');
    }

    public function test_skenario_florist_03_papan_produksi_tampil_tanpa_error(): void
    {
        $florist = $this->makeFlorist();
        $material = $this->makeMaterial(['stock' => 100]);
        Order::factory()->create(['status' => 'confirmed', 'customer_name' => 'Pelanggan Aktif']);
        Order::factory()->create(['status' => 'pending', 'customer_name' => 'Pelanggan Pending']);

        $this->actingAs($florist)->get('/production')
            ->assertOk()
            ->assertSee('Pelanggan Aktif')
            ->assertDontSee('Pelanggan Pending');
    }

    public function test_skenario_florist_04_pindah_in_assembly_ke_ready(): void
    {
        $florist = $this->makeFlorist();
        $order = Order::factory()->create(['status' => 'in_assembly']);

        $this->actingAs($florist)
            ->from('/production')
            ->post("/production/{$order->id}/status", ['status' => 'ready'])
            ->assertRedirect('/production')
            ->assertSessionHasNoErrors();

        $this->assertSame('ready', $order->fresh()->status);
    }

    public function test_skenario_florist_05_transisi_lain_ditolak_403(): void
    {
        $florist = $this->makeFlorist();

        // confirmed → ready: florist hanya boleh dari in_assembly
        $confirmed = Order::factory()->create(['status' => 'confirmed']);
        $this->actingAs($florist)->post("/production/{$confirmed->id}/status", ['status' => 'ready'])->assertForbidden();
        $this->assertSame('confirmed', $confirmed->fresh()->status);

        // ready → completed: urusan owner
        $ready = Order::factory()->create(['status' => 'ready']);
        $this->actingAs($florist)->post("/production/{$ready->id}/status", ['status' => 'completed'])->assertForbidden();
        $this->assertSame('ready', $ready->fresh()->status);

        // in_assembly → cancelled: tidak diizinkan untuk florist
        $inAssembly = Order::factory()->create(['status' => 'in_assembly']);
        $this->actingAs($florist)->post("/production/{$inAssembly->id}/status", ['status' => 'cancelled'])->assertForbidden();
        $this->assertSame('in_assembly', $inAssembly->fresh()->status);
    }

    public function test_skenario_florist_06_status_sembarangan_pada_papan_validasi_dulu(): void
    {
        $florist = $this->makeFlorist();
        $order = Order::factory()->create(['status' => 'in_assembly']);

        $this->actingAs($florist)->from('/production')->post("/production/{$order->id}/status", ['status' => 'hacked'])
            ->assertSessionHasErrors('status');

        $this->assertSame('in_assembly', $order->fresh()->status);
    }

    public function test_skenario_florist_07_laporan_spoilage_valid(): void
    {
        $florist = $this->makeFlorist();
        $material = $this->makeMaterial(['stock' => 10, 'name' => 'Mawar Layu']);

        $this->actingAs($florist)->post('/production/spoilage', [
            'material_id' => $material->id,
            'quantity' => 10,
            'reason' => 'Layu seluruhnya',
        ])->assertSessionHas('success');

        $this->assertEqualsWithDelta(0.0, (float) $material->fresh()->stock, 0.01);
    }

    public function test_skenario_florist_08_validasi_laporan_spoilage(): void
    {
        $florist = $this->makeFlorist();
        $material = $this->makeMaterial(['stock' => 10]);

        // Field wajib kosong
        $this->actingAs($florist)->from('/production')->post('/production/spoilage', [])
            ->assertSessionHasErrors(['material_id', 'quantity', 'reason']);

        // Quantity nol
        $this->actingAs($florist)->from('/production')->post('/production/spoilage', [
            'material_id' => $material->id,
            'quantity' => 0,
            'reason' => 'Coba',
        ])->assertSessionHasErrors('quantity');

        // Bahan tidak ada
        $this->actingAs($florist)->from('/production')->post('/production/spoilage', [
            'material_id' => 999999,
            'quantity' => 1,
            'reason' => 'Coba',
        ])->assertSessionHasErrors('material_id');

        $this->assertEqualsWithDelta(10.0, (float) $material->fresh()->stock, 0.01, 'Stok tidak berubah saat validasi gagal');
    }

    public function test_skenario_florist_09_spoilage_melebihi_stok_ditolak(): void
    {
        $florist = $this->makeFlorist();
        $material = $this->makeMaterial(['stock' => 3]);

        $this->actingAs($florist)->from('/production')->post('/production/spoilage', [
            'material_id' => $material->id,
            'quantity' => 5,
            'reason' => 'Salah ambil',
        ])->assertSessionHasErrors('quantity');

        $this->assertEqualsWithDelta(3.0, (float) $material->fresh()->stock, 0.01);
    }

    public function test_skenario_florist_10_seluruh_rute_owner_ditolak_403(): void
    {
        $florist = $this->makeFlorist();
        $order = Order::factory()->create(['status' => 'pending']);

        $ownerOnlyGet = [
            '/dashboard',
            '/materials',
            '/materials/create',
            '/products',
            '/products/create',
            '/orders',
            '/orders/create',
            "/orders/{$order->id}",
            '/reports',
            '/users',
            '/documents',
            "/print/{$order->id}/invoice",
            "/print/{$order->id}/card",
        ];

        foreach ($ownerOnlyGet as $url) {
            $this->actingAs($florist)->get($url)->assertForbidden("GET {$url} harus 403 untuk florist");
        }

        $this->actingAs($florist)->post('/orders', [])->assertForbidden();
        $this->actingAs($florist)->post('/materials', [])->assertForbidden();
        $this->actingAs($florist)->post('/products', [])->assertForbidden();
        $this->actingAs($florist)->post('/users', [])->assertForbidden();

        $material = $this->makeMaterial();
        $product = $this->makeProduct();
        $this->actingAs($florist)->put("/materials/{$material->id}", [])->assertForbidden();
        $this->actingAs($florist)->delete("/materials/{$material->id}")->assertForbidden();
        $this->actingAs($florist)->put("/products/{$product->id}", [])->assertForbidden();
        $this->actingAs($florist)->delete("/products/{$product->id}")->assertForbidden();
    }

    public function test_skenario_florist_11_konfirmasi_pembayaran_ditolak(): void
    {
        $florist = $this->makeFlorist();
        $owner = $this->makeOwner(['email' => 'owner-lain@raaflorist.id']);
        $material = $this->makeMaterial(['stock' => 50]);

        $this->actingAs($owner)->post('/orders', $this->orderPayload([
            'details' => [
                ['product_id' => null, 'quantity_product' => 1, 'unit_price' => 100000, 'material_id' => $material->id, 'material_quantity_used' => 5, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]));
        $order = Order::firstOrFail();

        $this->actingAs($florist)->post("/orders/{$order->id}/confirm")->assertForbidden();

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertEqualsWithDelta(50.0, (float) $material->fresh()->stock, 0.01);
    }

    public function test_skenario_florist_12_owner_membuat_pesanan_florist_langsung_mengerjakan(): void
    {
        // Perjalanan lintas peran: owner buat & konfirmasi → florist terima di papan → kerjakan → siap kirim
        $owner = $this->makeOwner();
        $florist = $this->makeFlorist(['email' => 'florist2@raaflorist.id']);
        $material = $this->makeMaterial(['stock' => 60]);

        $this->actingAs($owner)->post('/orders', $this->orderPayload([
            'customer_name' => 'Pelanggan Lintas Peran',
            'action' => 'confirm',
            'details' => [
                ['product_id' => null, 'quantity_product' => 1, 'unit_price' => 450000, 'material_id' => $material->id, 'material_quantity_used' => 8, 'is_main' => 1, 'custom_notes' => ''],
            ],
        ]));
        $order = Order::firstOrFail();
        $this->assertSame('confirmed', $order->status);

        $this->actingAs($owner)->post("/orders/{$order->id}/status", ['status' => 'in_assembly']);
        $this->assertSame('in_assembly', $order->fresh()->status);

        $this->actingAs($florist)->post("/production/{$order->id}/status", ['status' => 'ready']);
        $this->assertSame('ready', $order->fresh()->status);

        $this->actingAs($owner)->post("/orders/{$order->id}/status", ['status' => 'completed']);
        $this->assertSame('completed', $order->fresh()->status);

        $this->assertEqualsWithDelta(52.0, (float) $material->fresh()->stock, 0.01, 'Stok terpotong sekali saat konfirmasi');
    }
}

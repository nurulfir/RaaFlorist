<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * FR-03 — Katalog Produk
 */
class ProductTest extends TestCase
{
    public function test_tc_03_01_owner_menambah_produk_dengan_sku_unik(): void
    {
        $owner = $this->makeOwner();

        $response = $this->actingAs($owner)->post('/products', [
            'code' => 'BQT-CRM-02',
            'name' => 'Crimson Velvet Grand Rose',
            'selling_price' => 890000,
            'is_ready_stock' => 1,
        ]);

        $response->assertRedirect('/products');
        $this->assertDatabaseHas('products', [
            'code' => 'BQT-CRM-02',
            'name' => 'Crimson Velvet Grand Rose',
            'selling_price' => 890000,
        ]);

        $this->actingAs($owner)->get('/products')->assertOk()->assertSee('Crimson Velvet Grand Rose');
    }

    public function test_tc_03_02_validasi_negatif_sku_duplikat_ditolak(): void
    {
        $owner = $this->makeOwner();
        $this->makeProduct(['code' => 'BQT-ELY-04']);

        $response = $this->actingAs($owner)->from('/products/create')->post('/products', [
            'code' => 'BQT-ELY-04',
            'name' => 'Produk Duplikat',
            'selling_price' => 100000,
            'is_ready_stock' => 1,
        ]);

        $response->assertRedirect('/products/create');
        $response->assertSessionHasErrors('code');
        $this->assertDatabaseMissing('products', ['name' => 'Produk Duplikat']);
    }

    public function test_tc_03_03_florist_ditolak_mengakses_katalog_dan_master_bahan(): void
    {
        $florist = $this->makeFlorist();
        $this->makeProduct();

        $this->actingAs($florist)->get('/products')->assertForbidden();
        $this->actingAs($florist)->get('/products/create')->assertForbidden();
        $this->actingAs($florist)->get('/materials')->assertForbidden();
    }
}

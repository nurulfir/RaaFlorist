<?php

namespace Tests\Feature;

use App\Models\Material;
use Tests\TestCase;

/**
 * FR-02 — Master Bahan Baku · FR-07 — Peringatan Stok
 */
class MaterialTest extends TestCase
{
    public function test_tc_02_01_owner_menambah_bahan_baku_valid(): void
    {
        $owner = $this->makeOwner();

        $response = $this->actingAs($owner)->post('/materials', [
            'name' => 'Mawar Merah Holland Super',
            'category' => 'flower',
            'unit' => 'tangkai',
            'stock' => 12,
            'min_stock' => 50,
            'cost_price' => 6500,
        ]);

        $response->assertRedirect('/materials');
        $this->assertDatabaseHas('materials', [
            'name' => 'Mawar Merah Holland Super',
            'category' => 'flower',
            'unit' => 'tangkai',
        ]);

        $this->actingAs($owner)->get('/materials')->assertOk()->assertSee('Mawar Merah Holland Super');
    }

    public function test_tc_02_02_florist_ditolak_membuat_bahan_baku(): void
    {
        $florist = $this->makeFlorist();

        $response = $this->actingAs($florist)->post('/materials', [
            'name' => 'Bahan Ilegal',
            'category' => 'flower',
            'unit' => 'tangkai',
            'stock' => 10,
            'min_stock' => 5,
            'cost_price' => 1000,
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('materials', ['name' => 'Bahan Ilegal']);
    }

    public function test_tc_02_03_validasi_negatif_stok_negatif_ditolak(): void
    {
        $owner = $this->makeOwner();

        $response = $this->actingAs($owner)->from('/materials/create')->post('/materials', [
            'name' => 'Stok Negatif',
            'category' => 'flower',
            'unit' => 'tangkai',
            'stock' => -5,
            'min_stock' => 5,
            'cost_price' => 1000,
        ]);

        $response->assertRedirect('/materials/create');
        $response->assertSessionHasErrors('stock');
        $this->assertDatabaseMissing('materials', ['name' => 'Stok Negatif']);
    }

    public function test_tc_02_04_nilai_batas_stok_sama_dengan_min_stock_masuk_peringatan(): void
    {
        $owner = $this->makeOwner();
        $material = $this->makeMaterial([
            'name' => 'Pita Satin Dusty Rose',
            'category' => 'ribbon',
            'unit' => 'roll',
            'stock' => 5,
            'min_stock' => 5,
            'cost_price' => 16500,
        ]);

        $this->assertTrue($material->isLowStock());
        $this->assertSame('kritis', $material->status());

        $response = $this->actingAs($owner)->get('/dashboard');
        $response->assertOk();
        $response->assertSee('Pita Satin Dusty Rose');
        $response->assertSee('1 Bahan');
    }

    public function test_tc_02_05_pencarian_bahan_bekerja(): void
    {
        $owner = $this->makeOwner();
        $this->makeMaterial(['name' => 'Hydrangea Biru Premium']);
        $this->makeMaterial(['name' => 'Pita Satin Dusty Rose', 'category' => 'ribbon', 'unit' => 'roll']);

        $this->actingAs($owner)
            ->get('/materials?q=hydrangea')
            ->assertOk()
            ->assertSee('Hydrangea Biru Premium')
            ->assertDontSee('Pita Satin Dusty Rose');
    }
}

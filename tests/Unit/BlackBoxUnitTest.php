<?php

namespace Tests\Unit;

use App\Models\Material;
use App\Models\User;
use Tests\TestCase;

/**
 * UAS SQA — Level 1 (Unit) Black-Box Testing.
 * Tiap test case (UT-01..UT-06) diuji hanya dari input -> output,
 * tanpa membaca implementasi internal method.
 */
class BlackBoxUnitTest extends TestCase
{
    // UT-01 — Format Rupiah: partisi valid (EP)
    public function test_ut01_rupiah_formats_valid_amounts(): void
    {
        $this->assertSame('Rp 450.000', rupiah(450000));
        $this->assertSame('Rp 1.450.000', rupiah(1450000));
        $this->assertSame('Rp 999', rupiah(999));
    }

    // UT-02 — Format Rupiah: boundary value (BVA)
    public function test_ut02_rupiah_boundary_values(): void
    {
        $this->assertSame('Rp 0', rupiah(0));
        $this->assertSame('Rp 1.000', rupiah(1000));
        $this->assertSame('Rp 1.000.000', rupiah(1000000));
    }

    // UT-03 — Format Rupiah: input tidak valid / edge case (Error Guessing)
    public function test_ut03_rupiah_invalid_and_edge_inputs(): void
    {
        $this->assertSame('Rp 0', rupiah(null));
        $this->assertSame('Rp 0', rupiah('abc'));
        $this->assertSame('Rp -5.000', rupiah(-5000));
    }

    // UT-04 — Indikator stok rendah: boundary min_stock (BVA)
    public function test_ut04_material_is_low_stock_boundary(): void
    {
        $equal = new Material();
        $equal->stock = 10;
        $equal->min_stock = 10;
        $this->assertTrue($equal->isLowStock());

        $above = new Material();
        $above->stock = 11;
        $above->min_stock = 10;
        $this->assertFalse($above->isLowStock());

        $zero = new Material();
        $zero->stock = 0;
        $zero->min_stock = 10;
        $this->assertTrue($zero->isLowStock());
    }

    // UT-05 — Status stok: partisi habis / kritis / aman (EP)
    public function test_ut05_material_status_partitions(): void
    {
        $habis = new Material();
        $habis->stock = 0;
        $habis->min_stock = 10;
        $this->assertSame('habis', $habis->status());

        $kritis = new Material();
        $kritis->stock = 5;
        $kritis->min_stock = 10;
        $this->assertSame('kritis', $kritis->status());

        $aman = new Material();
        $aman->stock = 20;
        $aman->min_stock = 10;
        $this->assertSame('aman', $aman->status());
    }

    // UT-06 — Label role pengguna: owner / florist / role tak dikenal (EP + EG)
    public function test_ut06_user_role_labels(): void
    {
        $owner = new User();
        $owner->role = 'owner';
        $this->assertTrue($owner->isOwner());
        $this->assertFalse($owner->isFlorist());
        $this->assertSame('Admin / Owner', $owner->roleLabel());

        $florist = new User();
        $florist->role = 'florist';
        $this->assertTrue($florist->isFlorist());
        $this->assertSame('Florist / Perangkai', $florist->roleLabel());

        $unknown = new User();
        $unknown->role = 'manager';
        $this->assertFalse($unknown->isOwner());
        $this->assertSame('Florist / Perangkai', $unknown->roleLabel());
    }
}

<?php

namespace Tests\Feature;

use App\Models\Login;
use App\Models\User;
use Tests\TestCase;

/**
 * FR-01 — Autentikasi & Log Login
 */
class AuthTest extends TestCase
{
    public function test_tc_01_01_login_valid_owner_masuk_ke_dashboard(): void
    {
        $owner = $this->makeOwner();

        $response = $this->post('/login', [
            'email' => $owner->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($owner);
    }

    public function test_tc_01_02_login_sandi_salah_tetap_di_halaman_login(): void
    {
        $owner = $this->makeOwner();

        $response = $this->from('/login')->post('/login', [
            'email' => $owner->email,
            'password' => 'sandi-salah',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_tc_01_03_login_berhasil_mencatat_rekaman_ke_tabel_logins(): void
    {
        $owner = $this->makeOwner();

        $this->post('/login', [
            'email' => $owner->email,
            'password' => 'password',
        ]);

        $this->assertDatabaseCount('logins', 1);

        $login = Login::first();
        $this->assertNotNull($login);
        $this->assertSame($owner->id, $login->user_id);
        $this->assertNotNull($login->ip_address);
        $this->assertNotNull($login->user_agent);
        $this->assertNotNull($login->login_at);
    }

    public function test_tc_01_04_florist_login_diarahkan_ke_papan_produksi_bukan_dashboard(): void
    {
        $florist = $this->makeFlorist();

        $response = $this->post('/login', [
            'email' => $florist->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/production');
        $this->assertAuthenticatedAs($florist);
    }

    public function test_tc_01_05_tanpa_login_dialihkan_ke_halaman_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/orders')->assertRedirect('/login');
        $this->get('/production')->assertRedirect('/login');
    }

    public function test_tc_01_06_florist_ditolak_mengakses_dashboard_owner(): void
    {
        $florist = $this->makeFlorist();

        $this->actingAs($florist)->get('/dashboard')->assertForbidden();
    }
}

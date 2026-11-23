<?php

namespace Tests\Feature;

use Tests\TestCase;

class DashboardTest extends TestCase
{
    public function test_dashboard_renders_inside_app_shell(): void
    {
        $this->withoutVite();

        $response = $this->get('/dashboard');

        $response->assertOk()
            ->assertSee('Navigasi utama')
            ->assertSee('Manajemen Obat')
            ->assertSee('<title>Dashboard | HealTI</title>', false);
    }

    public function test_flash_message_is_shown_as_alert(): void
    {
        $this->withoutVite();

        $this->withSession(['success' => 'Data tersimpan.'])
            ->get('/dashboard')
            ->assertSee('alert-toast-success', false)
            ->assertSee('Data tersimpan.');
    }
}

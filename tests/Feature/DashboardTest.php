<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_dashboard_renders_inside_app_shell(): void
    {
        $this->actingAs(User::factory()->create(['nama' => 'Andi Wijaya']))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Navigasi utama')
            ->assertSee('Andi Wijaya')
            ->assertSee('<title>Dashboard | HealTI</title>', false);
    }

    public function test_flash_message_is_shown_as_alert(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['success' => 'Data tersimpan.'])
            ->get('/dashboard')
            ->assertSee('alert-toast-success', false)
            ->assertSee('Data tersimpan.');
    }
}

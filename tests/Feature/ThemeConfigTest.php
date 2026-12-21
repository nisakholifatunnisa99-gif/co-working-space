<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_auth_and_dashboard_pages_render_theme_css_variables_from_config(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="pg-theme-config"', false)
            ->assertSee('--pg-primary: #1B3800;', false)
            ->assertSee('--pg-accent: #94DD22;', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('id="pg-theme-config"', false)
            ->assertSee('--pg-btn-primary-bg: #94DD22;', false);

        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();

        $this->actingAs($pelanggan)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="pg-theme-config"', false)
            ->assertSee('--pg-header-dashboard-bg: #F4F6EE;', false);
    }

    public function test_custom_theme_config_values_emit_dynamic_css_variables_and_overrides(): void
    {
        $this->seed(DatabaseSeeder::class);

        config([
            'theme.brand.primary' => '#123456',
            'theme.header.dashboard_bg' => '#E8EEF5',
            'theme.button.primary_bg' => '#F59E0B',
            'theme.text.heading' => '#0F172A',
            'theme.footer.bg' => '#111827',
            'theme.fonts.heading' => 'Poppins',
            'theme.fonts.body' => 'DM Sans',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('--pg-primary: #123456;', false)
            ->assertSee('--pg-btn-primary-bg: #F59E0B;', false)
            ->assertSee('--pg-text-heading: #0F172A;', false)
            ->assertSee('--pg-footer-bg: #111827;', false)
            ->assertSee('family=Poppins:wght@500;600;700;800', false)
            ->assertSee('family=DM+Sans:wght@400;500;600;700', false)
            ->assertSee('--pg-font-heading: "Poppins"', false)
            ->assertSee('background-color: var(--pg-primary) !important;', false)
            ->assertSee('background-color: var(--pg-btn-primary-bg) !important;', false)
            ->assertSee('color: var(--pg-text-heading) !important;', false);

        $admin = Pengguna::query()->where('email', 'admin@pangrangoweb.id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('--pg-header-dashboard-bg: #E8EEF5;', false)
            ->assertSee('background-color: var(--pg-header-dashboard-bg) !important;', false);
    }
}

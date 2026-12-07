<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_links_to_menu_page(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Semua Menu');
        $response->assertSee(route('menu'));
    }

    public function test_menu_page_renders_successfully_with_categories_and_items(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get('/menu');

        $response->assertStatus(200);
        $response->assertSee('MENU CAFE');
        $response->assertSee('Jelajahi Beragam Rasa, Temukan Favoritmu.');
        $response->assertSee('Cari menu...');
        $response->assertSeeInOrder(['Semua', 'Coffee', 'Non-Coffee', 'Pastry', 'Main', 'Snack', 'Paket']);
        $response->assertSee('Fresh Focus Combo');
        $response->assertSee('Butterscotch Sea Salt Latte');
        $response->assertSee('Rp 50.000');
    }

    public function test_menu_page_accepts_controller_menus_override(): void
    {
        $customMenus = [
            (object) [
                'id' => 99,
                'name' => 'Kopi Susu Pangrango',
                'description' => 'Espresso house blend dengan gula aren organik.',
                'price' => 27000,
                'badge' => 'Baru',
                'category' => 'Coffee',
                'image' => asset('images/latte.jpg'),
            ],
        ];

        $html = view('pages.menu', ['menus' => $customMenus])->render();

        $this->assertStringContainsString('Kopi Susu Pangrango', $html);
        $this->assertStringContainsString('Rp 27.000', $html);
        $this->assertStringNotContainsString('Fresh Focus Combo', $html);
    }
}

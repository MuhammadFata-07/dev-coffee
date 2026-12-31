<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BerandaTest extends TestCase
{
    use RefreshDatabase;

    public function test_etalase_hanya_di_beranda_dan_hanya_menu_yang_bisa_dipesan(): void
    {
        $this->seed([CategorySeeder::class, ProductSeeder::class]);
        $this->get('/')->assertOk()->assertDontSee('class="etalase"', false)->assertSee('Americano'); // belum ada foto

        Product::query()->update(['image' => 'products/contoh.webp']);
        Product::where('name', 'Matcha Latte')->update(['stock' => 0]);

        $this->get('/')->assertOk()
            ->assertSee('<span class="panel-kata" aria-hidden="true">Caramel</span>', false)
            ->assertSee('<span class="panel-kata" aria-hidden="true">Vanilla</span>', false) // tidak ada di halaman 1 daftar menu
            ->assertDontSee('<span class="panel-kata" aria-hidden="true">Matcha</span>', false);

        $this->get('/?q=latte')->assertOk()->assertDontSee('class="etalase"', false)->assertSee('Caramel Latte');
    }

    public function test_detail_menyesuaikan_jenis_foto_menu(): void
    {
        $this->seed([CategorySeeder::class, ProductSeeder::class]);
        $menu = Product::where('name', 'Matcha Latte')->first();

        // Foto bawaan transparan: gelas di atas warna minumannya
        $menu->update(['image' => 'products/seed-matcha-latte.png']);
        $this->get("/menu/{$menu->id}")->assertOk()->assertSee('--latar: #59732A', false)->assertSee('class="panggung-cup"', false);

        // Foto unggahan admin: bingkai foto biasa
        $menu->update(['image' => 'products/unggahan.jpg']);
        $this->get("/menu/{$menu->id}")->assertOk()->assertSee('class="rasa rasa-matcha"', false)->assertDontSee('panggung', false);
    }
}

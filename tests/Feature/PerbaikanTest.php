<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerbaikanTest extends TestCase
{
    use RefreshDatabase;

    private function pelanggan(): User
    {
        $role = Role::firstOrCreate(['name' => 'pelanggan']);

        return User::create(['name' => 'Uji', 'email' => 'uji@contoh.test', 'password' => 'rahasia123', 'role_id' => $role->id, 'is_active' => true]);
    }

    private function produk(): Product
    {
        return Product::create(['category_id' => Category::create(['name' => 'Coffee'])->id, 'name' => 'Americano', 'price' => 13000,
            'stock' => 50, 'sugar_level' => 0, 'is_active' => true]);
    }

    public function test_batas_20_tidak_bisa_dilewati_dengan_menambah_dua_kali(): void
    {
        $produk = $this->produk();
        $this->actingAs($this->pelanggan());

        $this->post("/keranjang/{$produk->id}", ['qty' => 20])->assertSessionHas('success');
        $this->post("/keranjang/{$produk->id}", ['qty' => 5])->assertSessionHas('error');
        $this->assertSame(20, session('cart')[$produk->id . '-']['qty']);
    }

    public function test_login_diblokir_setelah_lima_kali_salah(): void
    {
        $this->pelanggan();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'uji@contoh.test', 'password' => 'salah']);
        }

        $this->post('/login', ['email' => 'UJI@contoh.test', 'password' => 'rahasia123'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->post('/login', ['email' => 'uji@contoh.test', 'password' => 'rahasia123']);
        $this->assertAuthenticated();
    }

    public function test_pesan_daftar_berbahasa_indonesia(): void
    {
        $this->pelanggan();
        $this->post('/register', ['email' => 'uji@contoh.test', 'password' => '123'])
            ->assertSessionHasErrors(['name' => 'Nama wajib diisi.', 'email' => 'Email sudah terdaftar.', 'password' => 'Kata sandi minimal 8 karakter.']);
    }

    public function test_alamat_aneh_tidak_error(): void
    {
        $this->get('/?q[]=x&kategori[]=1&page[]=2')->assertOk();
        $this->get('/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan')->assertSee('Lihat Menu');
    }
}

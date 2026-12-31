<?php

namespace App\Http\Controllers;

use App\Models\Addon;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    // Menu di etalase beranda, urut dari kiri
    private const ETALASE = ['Caramel Latte', 'Matcha Latte', 'Americano', 'Vanilla Latte', 'Chocolate Latte'];

    // Halaman beranda = katalog menu (hanya produk aktif)
    public function index(Request $request)
    {
        $query = Product::with('category')
            ->where('is_active', true)
            ->orderBy('name');

        if ($request->filled('kategori')) {
            $query->where('category_id', $request->kategori);
        }

        if ($request->filled('q')) {
            $query->where('name', 'like', '%' . $request->q . '%');
        }

        $products   = $query->paginate(12)->withQueryString();
        $categories = Category::orderBy('name')->get();

        // Hanya menu yang punya foto dan masih bisa dipesan
        $menu    = Product::whereIn('name', self::ETALASE)->where('is_active', true)->where('stock', '>', 0)->whereNotNull('image')->get();
        $etalase = collect(self::ETALASE)->map(fn ($nama) => $menu->firstWhere('name', $nama))->filter()->values();

        return view('home', compact('products', 'categories', 'etalase'));
    }

    // Detail produk
    public function show(Product $product)
    {
        // Produk nonaktif tidak boleh dilihat pelanggan (yang di-soft-delete otomatis 404)
        abort_unless($product->is_active, 404);

        $product->load('category');
        $addons = Addon::where('is_active', true)->orderBy('name')->get();

        return view('catalog.show', compact('product', 'addons'));
    }
}

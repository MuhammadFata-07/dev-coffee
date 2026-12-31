<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Cart;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CartController extends Controller
{
    public function __construct(private Cart $cart)
    {
    }

    public function index()
    {
        $lines = $this->cart->lines();
        $total = $this->cart->total($lines);

        return view('cart.index', compact('lines', 'total'));
    }

    // Tambah produk (dari halaman detail) ke keranjang
    public function store(Request $request, Product $product)
    {
        $data = $request->validate([
            'qty'      => ['required', 'integer', 'min:1', 'max:20'],
            'addons'   => ['nullable', 'array'],
            'addons.*' => ['integer', Rule::exists('addons', 'id')->where('is_active', true)],
        ], [
            'qty.required'    => 'Jumlah wajib diisi.',
            'qty.integer'     => 'Jumlah harus berupa angka bulat.',
            'qty.min'         => 'Jumlah minimal 1.',
            'qty.max'         => 'Jumlah maksimal 20 per pesanan.',
            'addons.*.exists' => 'Add-on yang dipilih tidak tersedia.',
        ]);

        if (! $product->is_active) {
            return back()->with('error', 'Menu ini sedang tidak tersedia.');
        }

        $sudahDiKeranjang = $this->cart->qtyOfProduct($product->id);

        if ($product->stock < 1) {
            return back()->with('error', 'Stok ' . $product->name . ' habis, tidak bisa dipesan.');
        }

        if ($sudahDiKeranjang + $data['qty'] > $product->stock) {
            return back()->withInput()->with('error', 'Stok ' . $product->name . ' tersisa ' . $product->stock
                . ($sudahDiKeranjang ? ' (di keranjangmu sudah ada ' . $sudahDiKeranjang . ')' : '') . '.');
        }

        $sebaris = $this->cart->qtyOfLine($product->id, $data['addons'] ?? []);

        if ($sebaris + $data['qty'] > Cart::MAKS_PER_ITEM) {
            return back()->withInput()->with('error', 'Maksimal ' . Cart::MAKS_PER_ITEM . ' per item. Di keranjangmu sudah ada '
                . $sebaris . ' ' . $product->name . '.');
        }

        $this->cart->add($product->id, $data['qty'], $data['addons'] ?? []);

        return redirect()->route('cart.index')
            ->with('success', $product->name . ' ditambahkan ke keranjang.');
    }

    // Ubah jumlah satu baris
    public function update(Request $request, string $key)
    {
        $line = $this->cart->raw()[$key] ?? null;
        abort_unless($line, 404);

        $data = $request->validate([
            'qty' => ['required', 'integer', 'min:1', 'max:20'],
        ], [
            'qty.required' => 'Jumlah wajib diisi.',
            'qty.min'      => 'Jumlah minimal 1. Gunakan tombol Hapus untuk membuang item.',
            'qty.max'      => 'Jumlah maksimal 20 per item.',
        ]);

        $product = Product::find($line['product_id']);
        $lainnya = $this->cart->qtyOfProduct($line['product_id'], $key);

        if (! $product || $lainnya + $data['qty'] > $product->stock) {
            return back()->with('error', 'Stok tidak cukup. Tersisa ' . ($product?->stock ?? 0) . '.');
        }

        $this->cart->updateQty($key, $data['qty']);

        return back()->with('success', 'Jumlah diperbarui.');
    }

    public function destroy(string $key)
    {
        $this->cart->remove($key);

        return back()->with('success', 'Item dihapus dari keranjang.');
    }

    public function clear()
    {
        $this->cart->clear();

        return redirect()->route('cart.index')->with('success', 'Keranjang dikosongkan.');
    }
}

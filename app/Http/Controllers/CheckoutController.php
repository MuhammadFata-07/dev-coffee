<?php

namespace App\Http\Controllers;

use App\Models\Addon;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockLog;
use App\Services\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function __construct(private Cart $cart)
    {
    }

    // Halaman checkout
    public function create()
    {
        if ($this->cart->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong.');
        }

        $lines = $this->cart->lines();

        if ($lines->contains(fn ($l) => $l->problem)) {
            return redirect()->route('cart.index')->with('error', 'Perbaiki item bertanda kuning di keranjang dulu.');
        }

        $total = $this->cart->total($lines);

        return view('checkout.create', compact('lines', 'total'));
    }

    // Simpan pesanan
    public function store(Request $request)
    {
        $data = $request->validate([
            'order_type'     => ['required', 'in:pickup,dine_in'],
            'table_no'       => ['nullable', 'required_if:order_type,dine_in', 'string', 'max:10'],
            'notes'          => ['nullable', 'string', 'max:255'],
            'payment_method' => ['required', 'in:tunai,qris,transfer'],
        ], [
            'order_type.required'     => 'Pilih jenis pesanan.',
            'order_type.in'           => 'Jenis pesanan tidak valid.',
            'table_no.required_if'    => 'Nomor meja wajib diisi untuk makan di tempat.',
            'table_no.max'            => 'Nomor meja maksimal 10 karakter.',
            'notes.max'               => 'Catatan maksimal 255 karakter.',
            'payment_method.required' => 'Pilih metode pembayaran.',
            'payment_method.in'       => 'Metode pembayaran tidak valid.',
        ]);

        $raw = collect($this->cart->raw());

        if ($raw->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong, pesanan tidak bisa dibuat.');
        }

        // Semua langkah di bawah berjalan dalam SATU transaksi:
        // kalau ada yang gagal, tidak ada data yang tersimpan dan stok tidak berubah.
        $hasil = DB::transaction(function () use ($raw, $data) {
            // 1. Kunci baris produk supaya stok tidak direbut pesanan lain di saat yang sama
            $products = Product::whereIn('id', $raw->pluck('product_id')->unique())
                ->lockForUpdate()->get()->keyBy('id');
            $addons = Addon::whereIn('id', $raw->pluck('addon_ids')->flatten()->unique())
                ->where('is_active', true)->get()->keyBy('id');

            // 2. Cek semua item SEBELUM menulis apa pun
            foreach ($raw->groupBy('product_id') as $productId => $lines) {
                $product = $products->get($productId);
                $qty     = $lines->sum('qty');

                if (! $product || ! $product->is_active) {
                    return 'Ada menu di keranjang yang sudah tidak tersedia. Periksa keranjangmu.';
                }
                if ($product->stock < $qty) {
                    return 'Stok ' . $product->name . ' tidak cukup (tersisa ' . $product->stock . ', dipesan ' . $qty . ').';
                }
            }
            foreach ($raw as $line) {
                foreach ($line['addon_ids'] as $addonId) {
                    if (! $addons->has($addonId)) {
                        return 'Ada add-on yang sudah tidak tersedia. Periksa keranjangmu.';
                    }
                }
            }

            // 3. Hitung total dari harga di database (bukan dari browser)
            $total = $raw->sum(function ($line) use ($products, $addons) {
                $addonTotal = collect($line['addon_ids'])->sum(fn ($id) => $addons[$id]->price);

                return ($products[$line['product_id']]->price + $addonTotal) * $line['qty'];
            });

            // 4. Buat pesanan
            $order = Order::create([
                'order_no'   => $this->generateOrderNo(),
                'user_id'    => auth()->id(),
                'order_type' => $data['order_type'],
                'table_no'   => $data['order_type'] === 'dine_in' ? $data['table_no'] : null,
                'status'     => Order::STATUS_MENUNGGU,
                'total'      => $total,
                'notes'      => $data['notes'] ?? null,
                'ordered_at' => now(),
            ]);

            // 5. Item pesanan + add-on. unit_price disalin dari harga produk SAAT INI,
            //    jadi perubahan harga di kemudian hari tidak mengubah pesanan ini.
            foreach ($raw as $line) {
                $product    = $products[$line['product_id']];
                $lineAddons = collect($line['addon_ids'])->map(fn ($id) => $addons[$id]);
                $subtotal   = ($product->price + $lineAddons->sum('price')) * $line['qty'];

                $item = $order->items()->create([
                    'product_id' => $product->id,
                    'qty'        => $line['qty'],
                    'unit_price' => $product->price,
                    'subtotal'   => $subtotal,
                ]);

                foreach ($lineAddons as $addon) {
                    $item->addons()->create([
                        'addon_id' => $addon->id,
                        'price'    => $addon->price,
                    ]);
                }
            }

            // 6. Kurangi stok + catat riwayat stok
            foreach ($raw->groupBy('product_id') as $productId => $lines) {
                $qty = (int) $lines->sum('qty');
                $products[$productId]->update(['stock' => $products[$productId]->stock - $qty]);

                StockLog::create([
                    'product_id' => $productId,
                    'user_id'    => auth()->id(),
                    'change_qty' => -$qty,
                    'reason'     => 'pesanan',
                ]);
            }

            // 7. Data pembayaran (diverifikasi kasir di FR-10)
            $order->payment()->create([
                'method' => $data['payment_method'],
                'amount' => $total,
                'status' => 'menunggu',
            ]);

            return $order;
        });

        // Kalau hasilnya teks, berarti ada pengecekan yang gagal (transaksi tidak menulis apa pun)
        if (is_string($hasil)) {
            return redirect()->route('cart.index')->with('error', $hasil);
        }

        $this->cart->clear();

        return redirect()->route('orders.show', $hasil)
            ->with('success', 'Pesanan ' . $hasil->order_no . ' berhasil dibuat.');
    }

    // Contoh: DEV-20261129-K7Q2 (dicek agar tidak kembar)
    private function generateOrderNo(): string
    {
        do {
            $no = 'DEV-' . now()->format('Ymd') . '-' . Str::upper(Str::random(4));
        } while (Order::where('order_no', $no)->exists());

        return $no;
    }
}

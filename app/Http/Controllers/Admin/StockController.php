<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    // Daftar harga & stok semua produk (yang belum diarsipkan)
    public function index(Request $request)
    {
        $query = Product::with('category')->orderBy('name');

        if ($request->filled('q')) {
            $query->where('name', 'like', '%' . $request->q . '%');
        }

        if ($request->stok === 'habis') {
            $query->where('stock', 0);
        } elseif ($request->stok === 'menipis') {
            $query->whereBetween('stock', [1, 10]);
        }

        $products = $query->paginate(15)->withQueryString();

        return view('admin.stock.index', compact('products'));
    }

    public function edit(Product $product)
    {
        $logs = $product->stockLogs()->with('user')->latest()->take(10)->get();

        return view('admin.stock.edit', compact('product', 'logs'));
    }

    // Ubah harga. Pesanan lama tidak berubah karena order_items menyimpan unit_price sendiri.
    public function updatePrice(Request $request, Product $product)
    {
        $data = $request->validate([
            'price' => ['required', 'integer', 'min:1'],
        ], [
            'price.required' => 'Harga wajib diisi.',
            'price.integer'  => 'Harga harus berupa angka bulat (rupiah).',
            'price.min'      => 'Harga harus lebih dari 0.',
        ]);

        $lama = $product->price;
        $product->update($data);

        return redirect()->route('admin.stock.edit', $product)
            ->with('success', 'Harga ' . $product->name . ' diubah dari Rp' . number_format($lama, 0, ',', '.')
                . ' menjadi Rp' . number_format($product->price, 0, ',', '.') . '. Pesanan lama tidak terpengaruh.');
    }

    // Tambah / kurangi stok, lalu catat ke stock_logs
    public function adjust(Request $request, Product $product)
    {
        $data = $request->validate([
            'type' => ['required', 'in:tambah,kurangi'],
            'qty'  => ['required', 'integer', 'min:1', 'max:10000'],
        ], [
            'type.required' => 'Pilih jenis penyesuaian.',
            'type.in'       => 'Jenis penyesuaian tidak valid.',
            'qty.required'  => 'Jumlah wajib diisi.',
            'qty.integer'   => 'Jumlah harus berupa angka bulat.',
            'qty.min'       => 'Jumlah minimal 1.',
            'qty.max'       => 'Jumlah maksimal 10.000.',
        ]);

        $change = $data['type'] === 'tambah' ? $data['qty'] : -$data['qty'];

        $ok = DB::transaction(function () use ($product, $change) {
            // Kunci baris produk agar tidak bentrok dengan pesanan yang masuk bersamaan
            $locked = Product::whereKey($product->id)->lockForUpdate()->first();

            if ($locked->stock + $change < 0) {
                return false;
            }

            $locked->update(['stock' => $locked->stock + $change]);

            StockLog::create([
                'product_id' => $locked->id,
                'user_id'    => auth()->id(),
                'change_qty' => $change,
                'reason'     => 'penyesuaian',
            ]);

            return true;
        });

        if (! $ok) {
            return back()->withInput()
                ->with('error', 'Stok tidak cukup. Stok saat ini ' . $product->fresh()->stock . ', tidak bisa dikurangi ' . abs($change) . '.');
        }

        return redirect()->route('admin.stock.edit', $product)
            ->with('success', 'Stok ' . $product->name . ' ' . ($change > 0 ? 'ditambah ' : 'dikurangi ') . abs($change)
                . '. Stok sekarang ' . $product->fresh()->stock . '.');
    }

    // Riwayat semua perubahan stok
    public function logs(Request $request)
    {
        $query = StockLog::with(['product', 'user'])->latest();

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->filled('reason')) {
            $query->where('reason', $request->reason);
        }

        $logs     = $query->paginate(20)->withQueryString();
        $products = Product::withTrashed()->orderBy('name')->get(['id', 'name']);

        return view('admin.stock.logs', compact('logs', 'products'));
    }
}

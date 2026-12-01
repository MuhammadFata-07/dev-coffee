<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderPlacer;
use Illuminate\Http\Request;

class WalkInOrderController extends Controller
{
    // Form pesanan walk-in (pelanggan datang langsung ke kedai)
    public function create()
    {
        $categories = Category::with(['products' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->orderBy('name')->get()
            ->filter(fn ($c) => $c->products->isNotEmpty());
        $addons = Addon::where('is_active', true)->orderBy('name')->get();

        return view('kasir.walkin.create', compact('categories', 'addons'));
    }

    public function store(Request $request, OrderPlacer $placer)
    {
        $data = $request->validate([
            'customer_name'    => ['required', 'string', 'max:100'],
            'order_type'       => ['required', 'in:pickup,dine_in'],
            'table_no'         => ['nullable', 'required_if:order_type,dine_in', 'string', 'max:10'],
            'notes'            => ['nullable', 'string', 'max:255'],
            'payment_method'   => ['required', 'in:tunai,qris,transfer'],
            'items'            => ['required', 'array'],
            'items.*.qty'      => ['nullable', 'integer', 'min:0', 'max:50'],
            'items.*.addons'   => ['nullable', 'array'],
            'items.*.addons.*' => ['integer'],
        ], [
            'customer_name.required'  => 'Nama pelanggan wajib diisi.',
            'customer_name.max'       => 'Nama pelanggan maksimal 100 karakter.',
            'order_type.required'     => 'Pilih jenis pesanan.',
            'table_no.required_if'    => 'Nomor meja wajib diisi untuk makan di tempat.',
            'table_no.max'            => 'Nomor meja maksimal 10 karakter.',
            'notes.max'               => 'Catatan maksimal 255 karakter.',
            'payment_method.required' => 'Pilih metode pembayaran.',
            'items.required'          => 'Pilih minimal 1 menu.',
            'items.*.qty.integer'     => 'Jumlah harus berupa angka bulat.',
            'items.*.qty.min'         => 'Jumlah tidak boleh negatif.',
            'items.*.qty.max'         => 'Jumlah maksimal 50 per menu.',
        ]);

        // Ambil hanya menu yang jumlahnya diisi > 0
        $lines = collect($data['items'])
            ->filter(fn ($item) => (int) ($item['qty'] ?? 0) > 0)
            ->map(fn ($item, $productId) => [
                'product_id' => (int) $productId,
                'qty'        => (int) $item['qty'],
                'addon_ids'  => array_values(array_map('intval', $item['addons'] ?? [])),
            ])
            ->values();

        // Walk-in dibayar langsung di kasir, jadi pembayaran langsung lunas dan pesanan diproses
        $hasil = $placer->place($lines, [
            'user_id'       => null,
            'customer_name' => $data['customer_name'],
            'order_type'    => $data['order_type'],
            'table_no'      => $data['order_type'] === 'dine_in' ? $data['table_no'] : null,
            'notes'         => $data['notes'] ?? null,
            'status'        => Order::STATUS_DIPROSES,
        ], [
            'method'      => $data['payment_method'],
            'status'      => Payment::STATUS_LUNAS,
            'verified_by' => auth()->id(),
            'paid_at'     => now(),
        ], auth()->id());

        if (is_string($hasil)) {
            return back()->withInput()->with('error', $hasil);
        }

        return redirect()->route('kasir.orders.show', $hasil)
            ->with('success', 'Pesanan walk-in ' . $hasil->order_no . ' atas nama ' . $hasil->customer_name . ' berhasil dibuat.');
    }
}

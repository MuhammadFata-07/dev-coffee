<?php

namespace App\Http\Controllers;

use App\Models\Order;

class OrderController extends Controller
{
    // Detail pesanan milik pelanggan yang sedang login
    // (riwayat pesanan dan status lengkap ditambahkan di FR-11)
    public function show(Order $order)
    {
        abort_unless((int) $order->user_id === (int) auth()->id(), 403);

        $order->load(['items.product', 'items.addons.addon', 'payment']);

        return view('orders.show', compact('order'));
    }
}

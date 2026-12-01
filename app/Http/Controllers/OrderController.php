<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    // Riwayat pesanan milik pelanggan yang sedang login
    public function index(Request $request)
    {
        $query = Order::with('payment')
            ->withSum('items', 'qty')
            ->where('user_id', auth()->id())
            ->latest('ordered_at');

        if ($request->status === 'aktif') {
            $query->whereIn('status', [Order::STATUS_MENUNGGU, Order::STATUS_DIPROSES, Order::STATUS_SIAP]);
        } elseif ($request->filled('status') && array_key_exists($request->status, Order::STATUS_LABELS)) {
            $query->where('status', $request->status);
        }

        $orders = $query->paginate(10)->withQueryString();

        return view('orders.index', compact('orders'));
    }

    // Detail pesanan
    public function show(Order $order)
    {
        abort_unless((int) $order->user_id === (int) auth()->id(), 403);

        $order->load(['items.product', 'items.addons.addon', 'payment']);

        return view('orders.show', compact('order'));
    }

    // Pelanggan membatalkan pesanan yang belum dibayar
    public function cancel(Order $order)
    {
        abort_unless((int) $order->user_id === (int) auth()->id(), 403);

        $gagal = $order->cancelAndRestock(auth()->id(), false);

        return $gagal
            ? back()->with('error', $gagal)
            : back()->with('success', 'Pesanan ' . $order->order_no . ' dibatalkan.');
    }
}

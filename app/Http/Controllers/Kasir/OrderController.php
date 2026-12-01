<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    // Daftar pesanan masuk. Default: pesanan aktif (belum selesai / batal).
    public function index(Request $request)
    {
        $status = $request->get('status', 'aktif');

        $query = Order::with(['user', 'payment'])->withSum('items', 'qty');

        if ($status === 'aktif') {
            $query->whereIn('status', [Order::STATUS_MENUNGGU, Order::STATUS_DIPROSES, Order::STATUS_SIAP])
                ->oldest('ordered_at'); // yang paling lama menunggu di atas
        } else {
            if (array_key_exists($status, Order::STATUS_LABELS)) {
                $query->where('status', $status);
            }
            $query->latest('ordered_at');
        }

        if ($request->filled('q')) {
            $query->where('order_no', 'like', '%' . $request->q . '%');
        }

        $orders = $query->paginate(15)->withQueryString();

        return view('kasir.orders.index', compact('orders', 'status'));
    }

    public function show(Order $order)
    {
        $order->load(['user', 'items.product', 'items.addons.addon', 'payment.verifier']);

        return view('kasir.orders.show', compact('order'));
    }

    // Majukan status: diproses -> siap -> selesai
    public function advance(Order $order)
    {
        $pesan = DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->first();
            $next  = $order->nextStatus();

            if (! $next) {
                return [false, 'Status ' . $order->statusLabel() . ' tidak bisa dimajukan dari sini.'];
            }
            if ($order->payment?->status !== Payment::STATUS_LUNAS) {
                return [false, 'Pembayaran pesanan ini belum lunas.'];
            }

            $order->update(['status' => $next]);

            return [true, 'Pesanan ' . $order->order_no . ' sekarang: ' . $order->statusLabel() . '.'];
        });

        return back()->with($pesan[0] ? 'success' : 'error', $pesan[1]);
    }

    // Kasir membatalkan pesanan (stok dikembalikan)
    public function cancel(Order $order)
    {
        $sudahLunas = $order->payment?->status === Payment::STATUS_LUNAS;
        $gagal      = $order->cancelAndRestock(auth()->id(), true);

        if ($gagal) {
            return back()->with('error', $gagal);
        }

        return back()->with('success', 'Pesanan ' . $order->order_no . ' dibatalkan dan stok dikembalikan.'
            . ($sudahLunas ? ' Pesanan ini sudah dibayar, kembalikan uang pelanggan secara manual.' : ''));
    }
}

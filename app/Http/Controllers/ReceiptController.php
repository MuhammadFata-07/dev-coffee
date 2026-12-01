<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;

class ReceiptController extends Controller
{
    // Struk digital: bisa dibuka pemilik pesanan atau kasir/admin, hanya untuk pesanan yang sudah lunas
    public function show(Order $order)
    {
        $user  = auth()->user();
        $boleh = (int) $order->user_id === (int) $user->id || $user->hasRole('kasir');
        abort_unless($boleh, 403);

        $order->load(['user', 'items.product', 'items.addons.addon', 'payment.verifier']);

        if ($order->payment?->status !== Payment::STATUS_LUNAS || $order->status === Order::STATUS_DIBATALKAN) {
            return back()->with('error', 'Struk hanya tersedia untuk pesanan yang sudah lunas dan tidak dibatalkan.');
        }

        return view('receipts.show', compact('order'));
    }
}

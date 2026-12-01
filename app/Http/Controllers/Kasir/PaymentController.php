<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    // Daftar pembayaran. Default: yang menunggu verifikasi.
    public function index(Request $request)
    {
        $status = $request->get('status', Payment::STATUS_MENUNGGU);

        $query = Payment::with(['order.user', 'verifier'])->latest();

        if (in_array($status, [Payment::STATUS_MENUNGGU, Payment::STATUS_LUNAS, Payment::STATUS_DITOLAK])) {
            $query->where('status', $status);
        }

        if ($request->filled('method')) {
            $query->where('method', $request->get('method'));
        }

        if ($request->filled('q')) {
            $query->whereHas('order', fn ($o) => $o->where('order_no', 'like', '%' . $request->q . '%'));
        }

        $payments = $query->paginate(15)->withQueryString();

        return view('kasir.payments.index', compact('payments', 'status'));
    }

    // Setujui pembayaran: pembayaran lunas, pesanan lanjut ke "diproses"
    public function approve(Payment $payment)
    {
        $pesan = DB::transaction(function () use ($payment) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();
            $order   = $payment->order;

            if ($payment->status === Payment::STATUS_LUNAS) {
                return 'Pembayaran ini sudah disetujui sebelumnya.';
            }
            if ($order->status !== Order::STATUS_MENUNGGU) {
                return 'Pesanan ' . $order->order_no . ' sudah tidak menunggu pembayaran.';
            }
            if ($payment->needsProof() && ! $payment->proof_image) {
                return 'Pelanggan belum mengunggah bukti pembayaran.';
            }

            $payment->update([
                'status'      => Payment::STATUS_LUNAS,
                'verified_by' => auth()->id(),
                'paid_at'     => now(),
            ]);
            $order->update(['status' => Order::STATUS_DIPROSES]);

            return null;
        });

        return $pesan
            ? back()->with('error', $pesan)
            : back()->with('success', 'Pembayaran ' . $payment->order->order_no . ' disetujui. Pesanan masuk ke tahap diproses.');
    }

    // Tolak pembayaran: pelanggan bisa unggah bukti baru
    public function reject(Payment $payment)
    {
        $pesan = DB::transaction(function () use ($payment) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();

            if ($payment->status === Payment::STATUS_LUNAS) {
                return 'Pembayaran yang sudah lunas tidak bisa ditolak.';
            }
            if (! $payment->needsProof()) {
                return 'Pembayaran tunai tidak perlu ditolak. Cukup setujui saat uang diterima.';
            }
            if ($payment->order->status !== Order::STATUS_MENUNGGU) {
                return 'Pesanan ini sudah tidak menunggu pembayaran.';
            }

            $payment->update([
                'status'      => Payment::STATUS_DITOLAK,
                'verified_by' => auth()->id(),
            ]);

            return null;
        });

        return $pesan
            ? back()->with('error', $pesan)
            : back()->with('success', 'Pembayaran ' . $payment->order->order_no . ' ditolak. Pelanggan dapat mengunggah bukti baru.');
    }
}

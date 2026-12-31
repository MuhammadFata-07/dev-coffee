<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    // Pelanggan mengunggah bukti bayar QRIS / transfer
    public function upload(Request $request, Order $order)
    {
        abort_unless((int) $order->user_id === (int) auth()->id(), 403);

        $payment = $order->payment;

        if (! $payment || ! $payment->needsProof()) {
            return back()->with('error', 'Pesanan ini tidak memerlukan bukti pembayaran.');
        }

        if ($order->status !== Order::STATUS_MENUNGGU || $payment->status === Payment::STATUS_LUNAS) {
            return back()->with('error', 'Pembayaran pesanan ini sudah tidak bisa diubah.');
        }

        $request->validate([
            'proof_image' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'proof_image.required' => 'Pilih file bukti pembayaran.',
            'proof_image.uploaded' => 'Foto gagal diunggah. Pastikan ukurannya maksimal 2 MB, lalu coba lagi.',
            'proof_image.image'    => 'File harus berupa gambar.',
            'proof_image.mimes'    => 'Bukti harus berformat JPG atau PNG.',
            'proof_image.max'      => 'Ukuran bukti maksimal 2 MB.',
        ]);

        // Disimpan di disk 'local' (storage/app/private), TIDAK bisa dibuka publik
        $path = $request->file('proof_image')->store('payment-proofs', 'local');
        $lama = $payment->proof_image;

        $payment->update([
            'proof_image' => $path,
            'status'      => Payment::STATUS_MENUNGGU, // kalau sebelumnya ditolak, kembali menunggu verifikasi
            'verified_by' => null,
        ]);

        if ($lama) {
            Storage::disk('local')->delete($lama);
        }

        return back()->with('success', 'Bukti pembayaran terkirim. Mohon tunggu verifikasi kasir.');
    }

    // Menampilkan gambar bukti (hanya pemilik pesanan atau kasir/admin)
    public function proof(Payment $payment)
    {
        $user = auth()->user();
        $boleh = (int) $payment->order?->user_id === (int) $user->id || $user->hasRole('kasir');

        abort_unless($boleh, 403);
        abort_unless($payment->proof_image && Storage::disk('local')->exists($payment->proof_image), 404);

        return Storage::disk('local')->response($payment->proof_image);
    }
}

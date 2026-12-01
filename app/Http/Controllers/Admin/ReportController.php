<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    // Pesanan yang dihitung sebagai penjualan: sudah dibayar dan tidak dibatalkan
    private const STATUS_TERJUAL = [Order::STATUS_DIPROSES, Order::STATUS_SIAP, Order::STATUS_SELESAI];

    public function index(Request $request)
    {
        $mode = $request->get('mode') === 'bulanan' ? 'bulanan' : 'harian';

        // Tentukan rentang waktu
        try {
            if ($mode === 'bulanan') {
                // ditambah '-01' agar tidak meleset ke bulan berikutnya (mis. 31 Februari)
                $awal  = Carbon::createFromFormat('Y-m-d', $request->get('bulan', now()->format('Y-m')) . '-01')->startOfMonth();
                $akhir = $awal->copy()->endOfMonth();
            } else {
                $awal  = Carbon::createFromFormat('Y-m-d', $request->get('tanggal', now()->format('Y-m-d')))->startOfDay();
                $akhir = $awal->copy()->endOfDay();
            }
        } catch (\Throwable $e) {
            return redirect()->route('admin.reports.index')->with('error', 'Format tanggal tidak valid.');
        }

        $orders = Order::whereIn('status', self::STATUS_TERJUAL)
            ->whereHas('payment', fn ($p) => $p->where('status', Payment::STATUS_LUNAS))
            ->whereBetween('ordered_at', [$awal, $akhir]);

        // Ringkasan
        $ringkasan = [
            'pendapatan' => (int) (clone $orders)->sum('total'),
            'pesanan'    => (clone $orders)->count(),
            'cangkir'    => (int) OrderItem::whereIn('order_id', (clone $orders)->select('id'))->sum('qty'),
            'walkin'     => (clone $orders)->whereNull('user_id')->count(),
            'dibatalkan' => Order::where('status', Order::STATUS_DIBATALKAN)->whereBetween('ordered_at', [$awal, $akhir])->count(),
        ];
        $ringkasan['rata2'] = $ringkasan['pesanan'] ? intdiv($ringkasan['pendapatan'], $ringkasan['pesanan']) : 0;

        // Per metode pembayaran
        $perMetode = Payment::whereIn('order_id', (clone $orders)->select('id'))
            ->selectRaw('method, COUNT(*) as jumlah, SUM(amount) as total')
            ->groupBy('method')->get();

        // Menu terlaris (10 teratas)
        $terlaris = OrderItem::with('product')
            ->whereIn('order_id', (clone $orders)->select('id'))
            ->selectRaw('product_id, SUM(qty) as terjual, SUM(subtotal) as pendapatan')
            ->groupBy('product_id')
            ->orderByDesc('terjual')
            ->limit(10)->get();

        // Rincian per hari (laporan bulanan) atau daftar pesanan (laporan harian)
        $perHari = $mode === 'bulanan'
            ? (clone $orders)->selectRaw('DATE(ordered_at) as tanggal, COUNT(*) as jumlah, SUM(total) as pendapatan')
                ->groupBy('tanggal')->orderBy('tanggal')->get()
            : collect();

        $daftar = $mode === 'harian'
            ? (clone $orders)->with(['user', 'payment'])->orderBy('ordered_at')->get()
            : collect();

        return view('admin.reports.index', compact(
            'mode', 'awal', 'akhir', 'ringkasan', 'perMetode', 'terlaris', 'perHari', 'daftar'
        ));
    }
}

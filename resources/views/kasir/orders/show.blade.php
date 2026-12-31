@extends('layouts.app')
@section('title', 'Pesanan ' . $order->order_no)

@section('content')
@php
    $metodeLabel = ['tunai' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer bank'];
    $tombolMaju  = ['diproses' => 'Tandai Siap', 'siap' => 'Tandai Selesai'];
@endphp

<div class="d-flex justify-content-between mb-3">
    <a href="{{ route('kasir.orders.index') }}" class="btn btn-sm btn-outline-secondary">&larr; Pesanan Masuk</a>
    @if ($order->payment?->status === 'lunas' && $order->status !== 'dibatalkan')
        <a href="{{ route('receipts.show', $order) }}" class="btn btn-sm btn-dev" target="_blank">Cetak Struk</a>
    @endif
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <h3 class="fw-bold mb-0">{{ $order->order_no }}</h3>
                        <small class="text-muted">{{ $order->ordered_at->format('d/m/Y H:i') }}</small>
                    </div>
                    <span class="badge fs-6 {{ $order->statusBadge() }}">{{ $order->statusLabel() }}</span>
                </div>

                <div class="row small mb-3">
                    <div class="col-md-6"><strong>Pelanggan:</strong> {{ $order->user?->name ?? $order->customer_name ?? '-' }}
                        @if (! $order->user_id) <span class="badge text-bg-light border">walk-in</span> @endif</div>
                    <div class="col-md-6"><strong>Jenis:</strong> {{ $order->order_type === 'dine_in' ? 'Dine in, meja ' . $order->table_no : 'Pickup' }}</div>
                    @if ($order->notes)
                        <div class="col-12 mt-1"><strong>Catatan:</strong> <span class="text-danger">{{ $order->notes }}</span></div>
                    @endif
                </div>

                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Menu</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>
                                <span class="fw-semibold">{{ $item->product?->name }}</span>
                                <small class="text-muted">(gula {{ $item->product?->sugar_level }}%)</small>
                                @if ($item->addons->isNotEmpty())
                                    <small class="d-block">+ {{ $item->addons->map(fn ($a) => $a->addon?->name)->join(', ') }}</small>
                                @endif
                            </td>
                            <td class="text-center fs-5">{{ $item->qty }}</td>
                            <td class="text-end">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                        <tr><th colspan="2" class="text-end">Total</th>
                            <th class="text-end fs-5">Rp{{ number_format($order->total, 0, ',', '.') }}</th></tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        {{-- Pembayaran --}}
        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <h6 class="fw-semibold">Pembayaran</h6>
                @php $pay = $order->payment; @endphp
                @if ($pay)
                    <p class="small mb-1">Metode: {{ $metodeLabel[$pay->method] ?? $pay->method }}</p>
                    <p class="small mb-1">Status: <strong>{{ ucfirst($pay->status) }}</strong>
                        @if ($pay->verifier) (oleh {{ $pay->verifier->name }}) @endif</p>
                    @if ($pay->proof_image)
                        <a href="{{ route('payments.proof', $pay) }}" target="_blank" class="small">Lihat bukti</a>
                    @endif
                    @if ($order->status === 'menunggu_pembayaran')
                        <a href="{{ route('kasir.payments.index', ['status' => 'semua', 'q' => $order->order_no]) }}"
                           class="btn btn-sm btn-outline-dark w-100 mt-2">Verifikasi pembayaran</a>
                    @endif
                @else
                    <p class="small text-muted mb-0">Belum ada data pembayaran.</p>
                @endif
            </div>
        </div>

        {{-- Aksi status --}}
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="fw-semibold">Ubah status</h6>
                @if (isset($tombolMaju[$order->status]))
                    <form method="POST" action="{{ route('kasir.orders.advance', $order) }}">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-dev w-100 mb-2">{{ $tombolMaju[$order->status] }}</button>
                    </form>
                @elseif ($order->status === 'menunggu_pembayaran')
                    <p class="small text-muted">Pesanan otomatis masuk "Diproses" setelah pembayaran disetujui.</p>
                @else
                    <p class="small text-muted mb-0">Pesanan sudah {{ strtolower($order->statusLabel()) }}.</p>
                @endif

                @if ($order->canBeCancelledByStaff())
                    <form method="POST" action="{{ route('kasir.orders.cancel', $order) }}"
                          onsubmit="return confirm('Batalkan pesanan {{ $order->order_no }}? Stok akan dikembalikan.')">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-outline-danger w-100">Batalkan Pesanan</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

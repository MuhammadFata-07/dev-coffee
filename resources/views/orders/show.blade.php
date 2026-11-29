@extends('layouts.app')
@section('title', 'Pesanan ' . $order->order_no)

@section('content')
@php
    $statusLabel = [
        'menunggu_pembayaran' => ['Menunggu pembayaran', 'text-bg-warning'],
        'diproses'            => ['Diproses', 'text-bg-primary'],
        'siap'                => ['Siap diambil', 'text-bg-success'],
        'selesai'             => ['Selesai', 'text-bg-secondary'],
        'dibatalkan'          => ['Dibatalkan', 'text-bg-danger'],
    ][$order->status] ?? [$order->status, 'text-bg-light'];

    $metodeLabel = ['tunai' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer bank'];
@endphp

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <small class="text-muted">Nomor pesanan</small>
                        <h3 class="fw-bold mb-0">{{ $order->order_no }}</h3>
                        <small class="text-muted">{{ $order->ordered_at->format('d/m/Y H:i') }}</small>
                    </div>
                    <span class="badge fs-6 {{ $statusLabel[1] }}">{{ $statusLabel[0] }}</span>
                </div>

                <div class="row mb-3 small">
                    <div class="col-6">
                        <strong>Jenis:</strong>
                        {{ $order->order_type === 'dine_in' ? 'Minum di tempat (meja ' . $order->table_no . ')' : 'Ambil di kedai' }}
                    </div>
                    <div class="col-6">
                        <strong>Pembayaran:</strong> {{ $metodeLabel[$order->payment?->method] ?? '-' }}
                    </div>
                    @if ($order->notes)
                        <div class="col-12 mt-1"><strong>Catatan:</strong> {{ $order->notes }}</div>
                    @endif
                </div>

                <table class="table align-middle">
                    <thead class="table-light">
                        <tr><th>Menu</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>
                                {{ $item->product?->name }}
                                <small class="text-muted d-block">Rp{{ number_format($item->unit_price, 0, ',', '.') }}
                                    @foreach ($item->addons as $ad)
                                        + {{ $ad->addon?->name }} (Rp{{ number_format($ad->price, 0, ',', '.') }})
                                    @endforeach
                                </small>
                            </td>
                            <td class="text-center">{{ $item->qty }}</td>
                            <td class="text-end">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                        <tr><th colspan="2" class="text-end">Total</th>
                            <th class="text-end fs-5">Rp{{ number_format($order->total, 0, ',', '.') }}</th></tr>
                    </tfoot>
                </table>

                @if ($order->status === 'menunggu_pembayaran')
                    <div class="alert alert-warning mb-0">
                        @if ($order->payment?->method === 'tunai')
                            Silakan bayar <strong>Rp{{ number_format($order->total, 0, ',', '.') }}</strong> di kasir dengan menyebutkan
                            nomor pesanan <strong>{{ $order->order_no }}</strong>.
                        @else
                            Silakan bayar <strong>Rp{{ number_format($order->total, 0, ',', '.') }}</strong> lewat
                            {{ $metodeLabel[$order->payment?->method] ?? '' }}, lalu unggah bukti pembayaran.
                            {{-- Form unggah bukti ditambahkan di FR-10 --}}
                        @endif
                    </div>
                @endif

                <a href="{{ route('home') }}" class="btn btn-outline-secondary mt-3">&larr; Kembali ke menu</a>
            </div>
        </div>
    </div>
</div>
@endsection

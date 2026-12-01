@extends('layouts.app')
@section('title', 'Pesanan ' . $order->order_no)

@section('content')
@php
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
                    <span class="badge fs-6 {{ $order->statusBadge() }}">{{ $order->statusLabel() }}</span>
                </div>

                {{-- Progres status pesanan (FR-11) --}}
                @if ($order->status === 'dibatalkan')
                    <div class="alert alert-danger py-2">Pesanan ini dibatalkan. Stok sudah dikembalikan.</div>
                @else
                    @php
                        $langkah = ['menunggu_pembayaran' => 'Bayar', 'diproses' => 'Diproses', 'siap' => 'Siap diambil', 'selesai' => 'Selesai'];
                        $posisi  = array_search($order->status, array_keys($langkah));
                    @endphp
                    <div class="d-flex text-center small mb-3">
                        @foreach (array_values($langkah) as $i => $nama)
                            <div class="flex-fill">
                                <div class="mx-auto rounded-circle d-flex align-items-center justify-content-center fw-bold mb-1
                                            {{ $i <= $posisi ? 'text-white' : 'text-muted border' }}"
                                     style="width: 32px; height: 32px; {{ $i <= $posisi ? 'background: var(--dev-green);' : '' }}">
                                    {{ ($i < $posisi || $order->status === 'selesai') ? '✓' : $i + 1 }}
                                </div>
                                <span class="{{ $i === $posisi ? 'fw-semibold' : 'text-muted' }}">{{ $nama }}</span>
                            </div>
                        @endforeach
                    </div>
                    @if ($order->status === 'siap')
                        <div class="alert alert-success py-2 fw-semibold">
                            Pesananmu sudah siap!
                            {{ $order->order_type === 'dine_in' ? 'Pesanan segera diantar ke meja ' . $order->table_no . '.' : 'Silakan ambil di kasir dengan menyebutkan nomor pesanan.' }}
                        </div>
                    @endif
                @endif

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

                {{-- Pembayaran (FR-10) --}}
                @php $pay = $order->payment; @endphp
                @if ($pay)
                    <div class="border rounded p-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong>Status pembayaran</strong>
                            @if ($pay->status === 'lunas')
                                <span class="badge text-bg-success">Lunas</span>
                            @elseif ($pay->status === 'ditolak')
                                <span class="badge text-bg-danger">Ditolak</span>
                            @elseif ($pay->proof_image)
                                <span class="badge text-bg-info">Menunggu verifikasi kasir</span>
                            @else
                                <span class="badge text-bg-warning">Belum dibayar</span>
                            @endif
                        </div>

                        @if ($pay->status === 'lunas')
                            <p class="mb-0 small text-muted">Dibayar {{ $pay->paid_at?->format('d/m/Y H:i') }}. Terima kasih!</p>
                        @elseif ($order->status === 'menunggu_pembayaran')
                            @if (! $pay->needsProof())
                                <p class="mb-0">Silakan bayar <strong>Rp{{ number_format($order->total, 0, ',', '.') }}</strong> di kasir dengan
                                    menyebutkan nomor pesanan <strong>{{ $order->order_no }}</strong>.</p>
                            @else
                                @if ($pay->status === 'ditolak')
                                    <div class="alert alert-danger small py-2">Bukti sebelumnya ditolak kasir. Silakan unggah bukti yang benar.</div>
                                @endif

                                <p class="small mb-2">Bayar <strong>Rp{{ number_format($order->total, 0, ',', '.') }}</strong> lewat
                                    {{ $metodeLabel[$pay->method] ?? $pay->method }}, lalu unggah foto/screenshot buktinya
                                    (JPG/PNG, maks 2 MB).</p>

                                @if ($pay->proof_image)
                                    <div class="mb-2">
                                        <a href="{{ route('payments.proof', $pay) }}" target="_blank">
                                            <img src="{{ route('payments.proof', $pay) }}" alt="Bukti pembayaran" class="rounded border"
                                                 style="max-height: 160px;">
                                        </a>
                                    </div>
                                @endif

                                <form method="POST" action="{{ route('payments.upload', $order) }}" enctype="multipart/form-data"
                                      class="d-flex flex-wrap gap-2 align-items-start">
                                    @csrf
                                    <div class="flex-grow-1">
                                        <input type="file" name="proof_image" accept=".jpg,.jpeg,.png" required
                                               class="form-control @error('proof_image') is-invalid @enderror">
                                        @error('proof_image') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <button class="btn btn-dev">{{ $pay->proof_image ? 'Ganti Bukti' : 'Unggah Bukti' }}</button>
                                </form>
                            @endif
                        @endif
                    </div>
                @endif

                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">&larr; Pesanan Saya</a>
                    <a href="{{ route('home') }}" class="btn btn-outline-secondary">Kembali ke menu</a>
                    @if ($order->payment?->status === 'lunas' && $order->status !== 'dibatalkan')
                        <a href="{{ route('receipts.show', $order) }}" class="btn btn-dev">Lihat Struk</a>
                    @endif
                    @if ($order->canBeCancelledByCustomer())
                        <form method="POST" action="{{ route('orders.cancel', $order) }}" class="ms-auto"
                              onsubmit="return confirm('Batalkan pesanan {{ $order->order_no }}?')">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn-outline-danger">Batalkan Pesanan</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

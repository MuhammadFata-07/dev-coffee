@extends('layouts.app')
@section('title', 'Verifikasi Pembayaran')

@section('content')
@php
    $metodeLabel = ['tunai' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'];
    $tabs = ['menunggu' => 'Menunggu', 'lunas' => 'Lunas', 'ditolak' => 'Ditolak', 'semua' => 'Semua'];
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Verifikasi Pembayaran</h3>
    <a href="{{ route('kasir.dashboard') }}" class="btn btn-outline-secondary">&larr; Panel Kasir</a>
</div>

<ul class="nav nav-pills mb-3">
    @foreach ($tabs as $value => $label)
        <li class="nav-item">
            <a href="{{ route('kasir.payments.index', array_merge(request()->only('method', 'q'), ['status' => $value])) }}"
               class="nav-link {{ $status === $value ? 'active' : '' }}"
               style="{{ $status === $value ? 'background: var(--dev-green);' : 'color: var(--dev-green);' }}">{{ $label }}</a>
        </li>
    @endforeach
</ul>

<form method="GET" class="row g-2 mb-3">
    <input type="hidden" name="status" value="{{ $status }}">
    <div class="col-md-3">
        <select name="method" class="form-select">
            <option value="">Semua metode</option>
            @foreach ($metodeLabel as $value => $label)
                <option value="{{ $value }}" @selected(request('method') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-5">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nomor pesanan">
    </div>
    <div class="col-md-4">
        <button class="btn btn-dev">Cari</button>
        <a href="{{ route('kasir.payments.index', ['status' => $status]) }}" class="btn btn-outline-secondary">Reset</a>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 tabel-kartu">
            <thead class="table-light">
                <tr>
                    <th>No. pesanan</th><th>Pelanggan</th><th>Metode</th><th class="text-end">Jumlah</th>
                    <th class="text-center">Bukti</th><th class="text-center">Status</th><th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($payments as $pay)
                @php $order = $pay->order; @endphp
                <tr>
                    <td>
                        <span class="fw-semibold">{{ $order?->order_no }}</span>
                        <small class="text-muted d-block">{{ $order?->ordered_at?->format('d/m/Y H:i') }}</small>
                    </td>
                    <td data-label="Pelanggan">{{ $order?->user?->name ?? $order?->customer_name ?? '-' }}</td>
                    <td data-label="Metode">{{ $metodeLabel[$pay->method] ?? $pay->method }}</td>
                    <td class="text-end" data-label="Jumlah">Rp{{ number_format($pay->amount, 0, ',', '.') }}</td>
                    <td class="text-center" data-label="Bukti">
                        @if ($pay->proof_image)
                            <a href="{{ route('payments.proof', $pay) }}" target="_blank">
                                <img src="{{ route('payments.proof', $pay) }}" alt="Bukti" class="rounded border"
                                     style="width: 48px; height: 48px; object-fit: cover;">
                            </a>
                        @elseif ($pay->needsProof())
                            <small class="text-muted">Belum diunggah</small>
                        @else
                            <small class="text-muted">Bayar di kasir</small>
                        @endif
                    </td>
                    <td class="text-center" data-label="Status">
                        @if ($pay->status === 'lunas')
                            <span class="badge text-bg-success">Lunas</span>
                            <small class="text-muted d-block">{{ $pay->verifier?->name }}</small>
                        @elseif ($pay->status === 'ditolak')
                            <span class="badge text-bg-danger">Ditolak</span>
                        @else
                            <span class="badge text-bg-warning">Menunggu</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap aksi">
                        @if ($pay->status !== 'lunas' && $order?->status === 'menunggu_pembayaran')
                            @if (! $pay->needsProof() || $pay->proof_image)
                                <form method="POST" action="{{ route('kasir.payments.approve', $pay) }}" class="d-inline"
                                      onsubmit="return confirm('Setujui pembayaran {{ $order->order_no }} sebesar Rp{{ number_format($pay->amount, 0, ',', '.') }}?')">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm btn-dev">{{ $pay->method === 'tunai' ? 'Terima tunai' : 'Setujui' }}</button>
                                </form>
                            @endif
                            @if ($pay->status === 'menunggu' && $pay->proof_image)
                                <form method="POST" action="{{ route('kasir.payments.reject', $pay) }}" class="d-inline"
                                      onsubmit="return confirm('Tolak pembayaran {{ $order->order_no }}?')">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm btn-outline-danger">Tolak</button>
                                </form>
                            @endif
                        @else
                            <small class="text-muted">-</small>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data pembayaran.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $payments->links() }}</div>
@endsection

@extends('layouts.app')
@section('title', 'Pesanan Masuk')

@section('content')
@php
    $tabs = [
        'aktif'               => 'Aktif',
        'menunggu_pembayaran' => 'Menunggu bayar',
        'diproses'            => 'Diproses',
        'siap'                => 'Siap',
        'selesai'             => 'Selesai',
        'dibatalkan'          => 'Dibatalkan',
        'semua'               => 'Semua',
    ];
    $tombolMaju = ['diproses' => 'Tandai Siap', 'siap' => 'Tandai Selesai'];
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Pesanan Masuk</h3>
    <div class="d-flex gap-2">
        <a href="{{ route('kasir.walkin.create') }}" class="btn btn-dev">+ Walk-in</a>
        <a href="{{ route('kasir.dashboard') }}" class="btn btn-outline-secondary">&larr; Panel Kasir</a>
    </div>
</div>

<ul class="nav nav-pills mb-3 flex-wrap">
    @foreach ($tabs as $value => $label)
        <li class="nav-item">
            <a href="{{ route('kasir.orders.index', array_merge(request()->only('q'), ['status' => $value])) }}"
               class="nav-link {{ $status === $value ? 'active' : '' }}"
               style="{{ $status === $value ? 'background: var(--dev-green);' : 'color: var(--dev-green);' }}">{{ $label }}</a>
        </li>
    @endforeach
</ul>

<form method="GET" class="row g-2 mb-3">
    <input type="hidden" name="status" value="{{ $status }}">
    <div class="col-md-5">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nomor pesanan">
    </div>
    <div class="col-md-4">
        <button class="btn btn-dev">Cari</button>
        <a href="{{ route('kasir.orders.index', ['status' => $status]) }}" class="btn btn-outline-secondary">Reset</a>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 tabel-kartu">
            <thead class="table-light">
                <tr>
                    <th>No. pesanan</th><th>Pelanggan</th><th>Jenis</th><th class="text-center">Item</th>
                    <th class="text-end">Total</th><th class="text-center">Status</th><th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($orders as $o)
                <tr>
                    <td>
                        <a href="{{ route('kasir.orders.show', $o) }}" class="fw-semibold text-dark">{{ $o->order_no }}</a>
                        <small class="text-muted d-block">{{ $o->ordered_at->format('d/m/Y H:i') }}</small>
                    </td>
                    <td data-label="Pelanggan">
                        {{ $o->user?->name ?? $o->customer_name ?? '-' }}
                        @if (! $o->user_id) <span class="badge text-bg-light border">walk-in</span> @endif
                    </td>
                    <td data-label="Jenis">{{ $o->order_type === 'dine_in' ? 'Meja ' . $o->table_no : 'Pickup' }}</td>
                    <td class="text-center" data-label="Item">{{ $o->items_sum_qty }}</td>
                    <td class="text-end" data-label="Total">Rp{{ number_format($o->total, 0, ',', '.') }}</td>
                    <td class="text-center" data-label="Status">
                        <span class="badge {{ $o->statusBadge() }}">{{ $o->statusLabel() }}</span>
                        @if ($o->status === 'menunggu_pembayaran')
                            <small class="d-block text-muted">bayar: {{ $o->payment?->status ?? '-' }}</small>
                        @endif
                    </td>
                    <td class="text-end text-nowrap aksi">
                        @if (isset($tombolMaju[$o->status]))
                            <form method="POST" action="{{ route('kasir.orders.advance', $o) }}" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-sm btn-dev">{{ $tombolMaju[$o->status] }}</button>
                            </form>
                        @elseif ($o->status === 'menunggu_pembayaran')
                            <a href="{{ route('kasir.payments.index', ['status' => 'semua', 'q' => $o->order_no]) }}"
                               class="btn btn-sm btn-outline-dark">Verifikasi bayar</a>
                        @endif
                        <a href="{{ route('kasir.orders.show', $o) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada pesanan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $orders->links() }}</div>
@endsection

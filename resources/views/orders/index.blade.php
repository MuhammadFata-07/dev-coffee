@extends('layouts.app')
@section('title', 'Pesanan Saya')

@section('content')
@php
    $tabs = ['' => 'Semua', 'aktif' => 'Aktif', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
@endphp

<h1 class="h3 mb-3">Pesanan Saya</h1>

<ul class="nav nav-pills mb-3">
    @foreach ($tabs as $value => $label)
        @php $aktif = (string) request('status') === (string) $value; @endphp
        <li class="nav-item">
            <a href="{{ route('orders.index', $value ? ['status' => $value] : []) }}"
               class="nav-link {{ $aktif ? 'active' : '' }}"
               style="{{ $aktif ? 'background: var(--dev-green);' : 'color: var(--dev-green);' }}">{{ $label }}</a>
        </li>
    @endforeach
</ul>

@forelse ($orders as $o)
    <a href="{{ route('orders.show', $o) }}" class="card shadow-sm mb-2 text-decoration-none text-dark">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <div class="fw-semibold">{{ $o->order_no }}</div>
                <small class="text-muted">
                    {{ $o->ordered_at->format('d/m/Y H:i') }} &middot; {{ $o->items_sum_qty }} item &middot;
                    {{ $o->order_type === 'dine_in' ? 'Dine in meja ' . $o->table_no : 'Pickup' }}
                </small>
            </div>
            <div class="text-end">
                <div class="fw-bold">Rp{{ number_format($o->total, 0, ',', '.') }}</div>
                <span class="badge {{ $o->statusBadge() }}">{{ $o->statusLabel() }}</span>
            </div>
        </div>
    </a>
@empty
    <div class="card shadow-sm">
        <div class="card-body text-center text-muted py-5">
            Belum ada pesanan.
            <div class="mt-3"><a href="{{ route('home') }}" class="btn btn-dev">Pesan Sekarang</a></div>
        </div>
    </div>
@endforelse

<div class="mt-3">{{ $orders->links() }}</div>
@endsection

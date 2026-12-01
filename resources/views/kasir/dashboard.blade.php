@extends('layouts.app')
@section('title', 'Panel Kasir')

@section('content')
@php
    $menungguVerifikasi = \App\Models\Payment::where('status', 'menunggu')
        ->whereHas('order', fn ($o) => $o->where('status', 'menunggu_pembayaran'))
        ->count();
    $perluDisiapkan = \App\Models\Order::where('status', 'diproses')->count();
@endphp

<h3 class="mb-3">Panel Kasir</h3>
<div class="row g-3">
    <div class="col-md-4">
        <a href="{{ route('kasir.walkin.create') }}" class="card shadow-sm text-decoration-none h-100">
            <div class="card-body">
                <h5 class="card-title text-dark">+ Pesanan Walk-in</h5>
                <p class="card-text text-muted mb-0">Catat pesanan pelanggan yang datang langsung ke kedai.</p>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="{{ route('kasir.orders.index') }}" class="card shadow-sm text-decoration-none h-100">
            <div class="card-body">
                <h5 class="card-title text-dark d-flex justify-content-between align-items-center">
                    Pesanan Masuk
                    @if ($perluDisiapkan > 0)
                        <span class="badge text-bg-primary">{{ $perluDisiapkan }}</span>
                    @endif
                </h5>
                <p class="card-text text-muted mb-0">Ubah status pesanan: diproses, siap, selesai, atau batalkan.</p>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="{{ route('kasir.payments.index') }}" class="card shadow-sm text-decoration-none h-100">
            <div class="card-body">
                <h5 class="card-title text-dark d-flex justify-content-between align-items-center">
                    Verifikasi Pembayaran
                    @if ($menungguVerifikasi > 0)
                        <span class="badge text-bg-warning">{{ $menungguVerifikasi }}</span>
                    @endif
                </h5>
                <p class="card-text text-muted mb-0">Terima pembayaran tunai, setujui atau tolak bukti QRIS/transfer.</p>
            </div>
        </a>
    </div>
</div>
@endsection

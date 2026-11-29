@extends('layouts.app')
@section('title', 'Riwayat Stok')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Riwayat Stok</h3>
    <a href="{{ route('admin.stock.index') }}" class="btn btn-outline-secondary">&larr; Harga &amp; Stok</a>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-5">
        <select name="product_id" class="form-select">
            <option value="">Semua produk</option>
            @foreach ($products as $p)
                <option value="{{ $p->id }}" @selected(request('product_id') == $p->id)>{{ $p->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <select name="reason" class="form-select">
            <option value="">Semua alasan</option>
            @foreach (['pesanan', 'pembatalan', 'penyesuaian'] as $r)
                <option value="{{ $r }}" @selected(request('reason') === $r)>{{ ucfirst($r) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <button class="btn btn-dev">Filter</button>
        <a href="{{ route('admin.stock.logs') }}" class="btn btn-outline-secondary">Reset</a>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Waktu</th><th>Produk</th><th class="text-center">Perubahan</th><th>Alasan</th><th>Oleh</th></tr>
            </thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td>{{ $log->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $log->product?->name ?? '-' }}</td>
                    <td class="text-center fw-semibold {{ $log->change_qty > 0 ? 'text-success' : 'text-danger' }}">
                        {{ $log->change_qty > 0 ? '+' : '' }}{{ $log->change_qty }}
                    </td>
                    <td>
                        @php
                            $warna = ['pesanan' => 'text-bg-primary', 'pembatalan' => 'text-bg-info', 'penyesuaian' => 'text-bg-secondary'];
                        @endphp
                        <span class="badge {{ $warna[$log->reason] ?? 'text-bg-light' }}">{{ ucfirst($log->reason) }}</span>
                    </td>
                    <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada riwayat stok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $logs->links() }}</div>
@endsection

@extends('layouts.app')
@section('title', 'Harga & Stok')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Kelola Harga &amp; Stok</h3>
    <a href="{{ route('admin.stock.logs') }}" class="btn btn-outline-dark">Riwayat Stok</a>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama produk">
    </div>
    <div class="col-md-3">
        <select name="stok" class="form-select">
            <option value="">Semua stok</option>
            <option value="menipis" @selected(request('stok') === 'menipis')>Menipis (1-10)</option>
            <option value="habis" @selected(request('stok') === 'habis')>Habis (0)</option>
        </select>
    </div>
    <div class="col-md-4">
        <button class="btn btn-dev">Cari</button>
        <a href="{{ route('admin.stock.index') }}" class="btn btn-outline-secondary">Reset</a>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nama</th><th>Kategori</th><th class="text-end">Harga</th>
                    <th class="text-center">Stok</th><th class="text-center">Status</th><th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($products as $p)
                <tr>
                    <td class="fw-semibold">{{ $p->name }}</td>
                    <td>{{ $p->category?->name ?? '-' }}</td>
                    <td class="text-end">Rp{{ number_format($p->price, 0, ',', '.') }}</td>
                    <td class="text-center">
                        @if ($p->stock == 0)
                            <span class="badge text-bg-danger">Habis</span>
                        @elseif ($p->stock <= 10)
                            <span class="badge text-bg-warning">{{ $p->stock }}</span>
                        @else
                            <span class="badge text-bg-secondary">{{ $p->stock }}</span>
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="badge {{ $p->is_active ? 'text-bg-success' : 'text-bg-warning' }}">{{ $p->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </td>
                    <td class="text-end">
                        <a href="{{ route('admin.stock.edit', $p) }}" class="btn btn-sm btn-dev">Atur</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Produk tidak ditemukan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $products->links() }}</div>
@endsection

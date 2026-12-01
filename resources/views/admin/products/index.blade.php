@extends('layouts.app')
@section('title', 'Kelola Produk')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Kelola Produk</h3>
    <a href="{{ route('admin.products.create') }}" class="btn btn-dev">+ Tambah Produk</a>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="category_id" class="form-select">
            <option value="">Semua kategori</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="status" class="form-select">
            <option value="">Semua status</option>
            <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
            <option value="arsip" @selected(request('status') === 'arsip')>Diarsipkan</option>
        </select>
    </div>
    <div class="col-md-4">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama produk">
    </div>
    <div class="col-md-3">
        <button class="btn btn-dev">Cari</button>
        <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Reset</a>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 70px;">Foto</th><th>Nama</th><th>Kategori</th>
                    <th class="text-end">Harga</th><th class="text-center">Stok</th><th class="text-center">Gula</th>
                    <th class="text-center">Status</th><th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($products as $p)
                <tr>
                    <td>
                        @if ($p->image_url)
                            <img src="{{ $p->image_url }}" alt="{{ $p->name }}" class="rounded border"
                                 style="width: 50px; height: 50px; object-fit: cover;">
                        @else
                            <div class="rounded border bg-light text-muted small d-flex align-items-center justify-content-center"
                                 style="width: 50px; height: 50px;">-</div>
                        @endif
                    </td>
                    <td class="fw-semibold">{{ $p->name }}</td>
                    <td>{{ $p->category?->name ?? '-' }}</td>
                    <td class="text-end">Rp{{ number_format($p->price, 0, ',', '.') }}</td>
                    <td class="text-center">
                        <span class="badge {{ $p->stock > 0 ? 'text-bg-secondary' : 'text-bg-danger' }}">{{ $p->stock }}</span>
                    </td>
                    <td class="text-center">{{ $p->sugar_level }}%</td>
                    <td class="text-center">
                        @if ($p->trashed())
                            <span class="badge text-bg-dark">Diarsipkan</span>
                        @elseif ($p->is_active)
                            <span class="badge text-bg-success">Aktif</span>
                        @else
                            <span class="badge text-bg-warning">Nonaktif</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        @if ($p->trashed())
                            <form method="POST" action="{{ route('admin.products.restore', $p->id) }}" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-sm btn-outline-success">Pulihkan</button>
                            </form>
                        @else
                            <a href="{{ route('admin.products.edit', $p) }}" class="btn btn-sm btn-outline-dark">Ubah</a>
                            <form method="POST" action="{{ route('admin.products.destroy', $p) }}" class="d-inline"
                                  onsubmit="return confirm('Hapus produk {{ $p->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada produk.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $products->links() }}</div>
@endsection
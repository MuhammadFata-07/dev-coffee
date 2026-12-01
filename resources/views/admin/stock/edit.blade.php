@extends('layouts.app')
@section('title', 'Atur Harga & Stok')

@section('content')
<a href="{{ route('admin.stock.index') }}" class="btn btn-sm btn-outline-secondary mb-3">&larr; Kembali</a>
<h3 class="mb-3">{{ $product->name }}</h3>

<div class="row g-3">
    {{-- Ubah harga --}}
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-body p-4">
                <h5>Harga</h5>
                <p class="text-muted small mb-3">Harga saat ini: <strong>Rp{{ number_format($product->price, 0, ',', '.') }}</strong>.
                    Perubahan harga hanya berlaku untuk pesanan baru.</p>
                <form method="POST" action="{{ route('admin.stock.price', $product) }}">
                    @csrf
                    @method('PATCH')
                    <label class="form-label" for="price">Harga baru (Rp)</label>
                    <input type="number" id="price" name="price" min="1" step="1"
                           value="{{ old('price', $product->price) }}"
                           class="form-control mb-3 @error('price') is-invalid @enderror" required>
                    @error('price') <div class="invalid-feedback d-block mb-2">{{ $message }}</div> @enderror
                    <button class="btn btn-dev">Simpan Harga</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Penyesuaian stok --}}
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-body p-4">
                <h5>Stok</h5>
                <p class="text-muted small mb-3">Stok saat ini: <strong>{{ $product->stock }}</strong>.
                    Setiap perubahan dicatat di riwayat stok.</p>
                <form method="POST" action="{{ route('admin.stock.adjust', $product) }}">
                    @csrf
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label" for="type">Jenis</label>
                            <select id="type" name="type" class="form-select @error('type') is-invalid @enderror" required>
                                <option value="tambah" @selected(old('type') === 'tambah')>Tambah (+)</option>
                                <option value="kurangi" @selected(old('type') === 'kurangi')>Kurangi (-)</option>
                            </select>
                            @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-6">
                            <label class="form-label" for="qty">Jumlah</label>
                            <input type="number" id="qty" name="qty" min="1" step="1" value="{{ old('qty') }}"
                                   class="form-control @error('qty') is-invalid @enderror" required>
                            @error('qty') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <button class="btn btn-dev">Simpan Stok</button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- 10 riwayat terakhir produk ini --}}
<div class="card shadow-sm mt-3">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <strong>10 perubahan stok terakhir</strong>
        <a href="{{ route('admin.stock.logs', ['product_id' => $product->id]) }}" class="small">Lihat semua</a>
    </div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr><th>Waktu</th><th class="text-center">Perubahan</th><th>Alasan</th><th>Oleh</th></tr>
            </thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td>{{ $log->created_at->format('d/m/Y H:i') }}</td>
                    <td class="text-center fw-semibold {{ $log->change_qty > 0 ? 'text-success' : 'text-danger' }}">
                        {{ $log->change_qty > 0 ? '+' : '' }}{{ $log->change_qty }}
                    </td>
                    <td>{{ ucfirst($log->reason) }}</td>
                    <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada riwayat.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

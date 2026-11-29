@extends('layouts.app')
@section('title', 'Keranjang')

@section('content')
<h3 class="mb-3">Keranjang</h3>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

@if ($lines->isEmpty())
    <div class="card shadow-sm">
        <div class="card-body text-center py-5">
            <p class="text-muted mb-3">Keranjangmu masih kosong.</p>
            <a href="{{ route('home') }}" class="btn btn-dev">Lihat Menu</a>
        </div>
    </div>
@else
    @php $adaMasalah = $lines->contains(fn ($l) => $l->problem); @endphp

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Menu</th><th class="text-end">Harga satuan</th>
                        <th class="text-center" style="width: 170px;">Jumlah</th>
                        <th class="text-end">Subtotal</th><th></th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($lines as $line)
                    <tr class="{{ $line->problem ? 'table-warning' : '' }}">
                        <td>
                            <div class="fw-semibold">{{ $line->product?->name ?? 'Menu tidak ditemukan' }}</div>
                            @if ($line->addons->isNotEmpty())
                                <small class="text-muted">+ {{ $line->addons->pluck('name')->join(', ') }}</small>
                            @endif
                            @if ($line->product)
                                <div><small class="text-muted">Gula {{ $line->product->sugar_level }}%</small></div>
                            @endif
                            @if ($line->problem)
                                <div><small class="text-danger fw-semibold">{{ $line->problem }}</small></div>
                            @endif
                        </td>
                        <td class="text-end">Rp{{ number_format($line->unit_price, 0, ',', '.') }}</td>
                        <td class="text-center">
                            <form method="POST" action="{{ route('cart.update', $line->key) }}" class="d-flex gap-1 justify-content-center">
                                @csrf
                                @method('PATCH')
                                <input type="number" name="qty" value="{{ $line->qty }}" min="1" max="20"
                                       class="form-control form-control-sm text-center" style="width: 70px;">
                                <button class="btn btn-sm btn-outline-dark">Ubah</button>
                            </form>
                        </td>
                        <td class="text-end fw-semibold">Rp{{ number_format($line->subtotal, 0, ',', '.') }}</td>
                        <td class="text-end">
                            <form method="POST" action="{{ route('cart.destroy', $line->key) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <th colspan="3" class="text-end">Total</th>
                        <th class="text-end fs-5">Rp{{ number_format($total, 0, ',', '.') }}</th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between gap-2 mt-3">
        <div class="d-flex gap-2">
            <a href="{{ route('home') }}" class="btn btn-outline-secondary">&larr; Tambah menu lain</a>
            <form method="POST" action="{{ route('cart.clear') }}" onsubmit="return confirm('Kosongkan keranjang?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger">Kosongkan</button>
            </form>
        </div>

        @if ($adaMasalah)
            <button class="btn btn-secondary" disabled>Perbaiki item bertanda kuning dulu</button>
        @elseif (Route::has('checkout.create'))
            <a href="{{ route('checkout.create') }}" class="btn btn-dev">Lanjut ke Checkout &rarr;</a>
        @else
            {{-- Diaktifkan di FR-09 --}}
            <button class="btn btn-dev" disabled>Checkout (segera hadir)</button>
        @endif
    </div>
@endif
@endsection

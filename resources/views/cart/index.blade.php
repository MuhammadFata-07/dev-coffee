@extends('layouts.app')
@section('title', 'Keranjang')

@section('content')
<h1 class="h3 mb-3">Keranjang</h1>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

@if ($lines->isEmpty())
    <div class="kosong">
        <p>Keranjangmu masih kosong.</p>
        <a href="{{ route('home') }}#menu" class="btn btn-dev">Lihat Menu</a>
    </div>
@else
    @php $adaMasalah = $lines->contains(fn ($l) => $l->problem); @endphp

    <div class="row g-4 g-lg-5">
        <div class="col-lg-8">
            @foreach ($lines as $line)
                <div @class(['item-keranjang', 'masalah' => $line->problem])>
                    @include('partials.foto', ['produk' => $line->product])
                    <div class="info">
                        <div class="fw-semibold">{{ $line->product?->name ?? 'Menu tidak ditemukan' }}</div>
                        <small class="text-muted d-block">
                            Rp{{ number_format($line->unit_price, 0, ',', '.') }}@if ($line->product), gula {{ $line->product->sugar_level }}%@endif
                        </small>
                        @if ($line->addons->isNotEmpty())
                            <small class="text-muted d-block">+ {{ $line->addons->pluck('name')->join(', ') }}</small>
                        @endif
                        @if ($line->problem)
                            <small class="text-danger fw-semibold d-block">{{ $line->problem }}</small>
                        @endif
                    </div>
                    <div class="jumlah-form">
                        <form method="POST" action="{{ route('cart.update', $line->key) }}">
                            @csrf
                            @method('PATCH')
                            <div class="jumlah" data-kirim>
                                <button type="button" data-ubah="-1" aria-label="Kurangi">&minus;</button>
                                <input type="number" name="qty" value="{{ $line->qty }}" min="1" max="{{ max(1, min(\App\Services\Cart::MAKS_PER_ITEM, $line->product?->stock ?? 1)) }}" aria-label="Jumlah {{ $line->product?->name }}">
                                <button type="button" data-ubah="1" aria-label="Tambah">+</button>
                            </div>
                            <noscript><button class="btn btn-sm btn-outline-dark">Ubah</button></noscript>
                        </form>
                        <form method="POST" action="{{ route('cart.destroy', $line->key) }}">
                            @csrf
                            @method('DELETE')
                            <button class="hapus" aria-label="Hapus {{ $line->product?->name }}">Hapus</button>
                        </form>
                    </div>
                    <div class="text-end fw-semibold harga">Rp{{ number_format($line->subtotal, 0, ',', '.') }}</div>
                </div>
            @endforeach

            <div class="d-flex flex-wrap gap-2 mt-4">
                <a href="{{ route('home') }}#menu" class="btn btn-outline-secondary">Tambah menu lain</a>
                <form method="POST" action="{{ route('cart.clear') }}" onsubmit="return confirm('Kosongkan keranjang?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-outline-danger">Kosongkan</button>
                </form>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card ringkasan">
                <div class="card-body p-4">
                    <div class="total-baris mb-3"><span>Total</span><span>Rp{{ number_format($total, 0, ',', '.') }}</span></div>
                    @if ($adaMasalah)
                        <button class="btn btn-secondary w-100" disabled>Perbaiki item bertanda kuning dulu</button>
                    @else
                        <a href="{{ route('checkout.create') }}" class="btn btn-dev btn-lg w-100">Lanjut ke Checkout</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

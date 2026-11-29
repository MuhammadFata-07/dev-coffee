@extends('layouts.app')
@section('title', 'Menu')

@section('content')
<div class="text-center mb-4">
    <h1 class="fw-bold mb-1">Dev Coffee &amp; Drinks</h1>
    <p class="text-muted mb-0">Pesan minuman favoritmu, ambil di kedai atau minum di tempat.</p>
</div>

{{-- Filter kategori --}}
<div class="d-flex flex-wrap justify-content-center gap-2 mb-3">
    <a href="{{ route('home', request()->only('q')) }}"
       class="btn btn-sm {{ request('kategori') ? 'btn-outline-dark' : 'btn-dev' }}">Semua</a>
    @foreach ($categories as $c)
        <a href="{{ route('home', array_merge(request()->only('q'), ['kategori' => $c->id])) }}"
           class="btn btn-sm {{ request('kategori') == $c->id ? 'btn-dev' : 'btn-outline-dark' }}">{{ $c->name }}</a>
    @endforeach
</div>

{{-- Pencarian --}}
<form method="GET" action="{{ route('home') }}" class="row g-2 justify-content-center mb-4">
    @if (request('kategori'))
        <input type="hidden" name="kategori" value="{{ request('kategori') }}">
    @endif
    <div class="col-md-5">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari menu, misal: latte">
    </div>
    <div class="col-auto">
        <button class="btn btn-dev">Cari</button>
        @if (request('q') || request('kategori'))
            <a href="{{ route('home') }}" class="btn btn-outline-secondary">Reset</a>
        @endif
    </div>
</form>

{{-- Daftar produk --}}
<div class="row g-3">
    @forelse ($products as $p)
        <div class="col-6 col-md-4 col-lg-3">
            <div class="card h-100 shadow-sm border-0">
                <a href="{{ route('catalog.show', $p) }}" class="position-relative">
                    @if ($p->image_url)
                        <img src="{{ $p->image_url }}" alt="{{ $p->name }}" class="card-img-top"
                             style="aspect-ratio: 1 / 1; object-fit: cover;">
                    @else
                        <div class="card-img-top d-flex align-items-center justify-content-center text-white fw-bold fs-1"
                             style="aspect-ratio: 1 / 1; background: var(--dev-green);">{{ mb_substr($p->name, 0, 1) }}</div>
                    @endif
                    @if ($p->stock < 1)
                        <span class="badge text-bg-danger position-absolute top-0 start-0 m-2">Habis</span>
                    @endif
                </a>
                <div class="card-body d-flex flex-column">
                    <small class="text-muted">{{ $p->category?->name }}</small>
                    <h6 class="card-title mb-1">
                        <a href="{{ route('catalog.show', $p) }}" class="text-dark text-decoration-none">{{ $p->name }}</a>
                    </h6>
                    <small class="text-muted mb-2">Gula {{ $p->sugar_level }}%</small>
                    <div class="mt-auto d-flex justify-content-between align-items-center">
                        <span class="fw-bold">Rp{{ number_format($p->price, 0, ',', '.') }}</span>
                        <a href="{{ route('catalog.show', $p) }}" class="btn btn-sm btn-dev">Detail</a>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12 text-center text-muted py-5">Menu tidak ditemukan.</div>
    @endforelse
</div>

<div class="mt-4">{{ $products->links() }}</div>
@endsection

@extends('layouts.app')
@section('title', $product->name)

@section('content')
<a href="{{ route('home') }}" class="btn btn-sm btn-outline-secondary mb-3">&larr; Kembali ke menu</a>

<div class="card shadow-sm border-0">
    <div class="row g-0">
        <div class="col-md-5">
            @if ($product->image_url)
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="img-fluid rounded-start w-100"
                     style="aspect-ratio: 1 / 1; object-fit: cover;">
            @else
                <div class="d-flex align-items-center justify-content-center text-white fw-bold rounded-start"
                     style="aspect-ratio: 1 / 1; background: var(--dev-green); font-size: 5rem;">{{ mb_substr($product->name, 0, 1) }}</div>
            @endif
        </div>

        <div class="col-md-7">
            <div class="card-body p-4">
                <span class="badge text-bg-light border mb-2">{{ $product->category?->name }}</span>
                <h2 class="fw-bold mb-1">{{ $product->name }}</h2>
                <h4 class="mb-3" style="color: var(--dev-green);">Rp{{ number_format($product->price, 0, ',', '.') }}</h4>

                @if ($product->description)
                    <p class="text-muted">{{ $product->description }}</p>
                @endif

                <ul class="list-unstyled mb-4">
                    <li><strong>Tingkat gula:</strong> {{ $product->sugar_level }}%</li>
                    <li>
                        <strong>Stok:</strong>
                        @if ($product->stock > 0)
                            <span class="text-success">Tersedia ({{ $product->stock }})</span>
                        @else
                            <span class="text-danger fw-semibold">Habis</span>
                        @endif
                    </li>
                </ul>

                <h6 class="fw-semibold">Add-on tersedia</h6>
                @if ($addons->isEmpty())
                    <p class="text-muted small">Belum ada add-on.</p>
                @else
                    <ul class="list-group mb-4">
                        @foreach ($addons as $a)
                            <li class="list-group-item d-flex justify-content-between">
                                <span>{{ $a->name }}</span>
                                <span class="text-muted">+Rp{{ number_format($a->price, 0, ',', '.') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($product->stock > 0)
                    {{-- Tombol ini diaktifkan di FR-08 (keranjang) --}}
                    <button class="btn btn-dev w-100" disabled>Tambah ke keranjang (segera hadir)</button>
                @else
                    <button class="btn btn-secondary w-100" disabled>Stok habis, tidak bisa dipesan</button>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

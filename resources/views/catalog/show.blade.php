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

                @if ($product->stock < 1)
                    <button class="btn btn-secondary w-100" disabled>Stok habis, tidak bisa dipesan</button>
                @elseif (! auth()->check())
                    <a href="{{ route('login') }}" class="btn btn-dev w-100">Masuk untuk memesan</a>
                @elseif (! auth()->user()->hasRole('pelanggan'))
                    <div class="alert alert-secondary mb-0 small">Pemesanan online hanya untuk akun pelanggan.</div>
                @else
                    <form method="POST" action="{{ route('cart.store', $product) }}" id="form-keranjang">
                        @csrf
                        <h6 class="fw-semibold">Tambahan (opsional)</h6>
                        @forelse ($addons as $a)
                            <div class="form-check">
                                <input class="form-check-input addon" type="checkbox" name="addons[]" value="{{ $a->id }}"
                                       id="addon{{ $a->id }}" data-price="{{ $a->price }}"
                                       @checked(in_array($a->id, old('addons', [])))>
                                <label class="form-check-label d-flex justify-content-between" for="addon{{ $a->id }}">
                                    <span>{{ $a->name }}</span>
                                    <span class="text-muted ms-3">+Rp{{ number_format($a->price, 0, ',', '.') }}</span>
                                </label>
                            </div>
                        @empty
                            <p class="text-muted small">Belum ada add-on.</p>
                        @endforelse
                        @error('addons.*') <div class="text-danger small">{{ $message }}</div> @enderror

                        <div class="row g-2 align-items-end mt-3">
                            <div class="col-4">
                                <label class="form-label" for="qty">Jumlah</label>
                                <input type="number" id="qty" name="qty" min="1" max="{{ min(20, $product->stock) }}"
                                       value="{{ old('qty', 1) }}" class="form-control @error('qty') is-invalid @enderror" required>
                            </div>
                            <div class="col-8 text-end">
                                <small class="text-muted d-block">Total</small>
                                <span class="fs-4 fw-bold" id="total-harga">Rp{{ number_format($product->price, 0, ',', '.') }}</span>
                            </div>
                        </div>
                        @error('qty') <div class="text-danger small">{{ $message }}</div> @enderror

                        <button class="btn btn-dev w-100 mt-3">Tambah ke Keranjang</button>
                    </form>

                    <script>
                        // Hitung total otomatis: (harga menu + add-on) x jumlah
                        (function () {
                            const form = document.getElementById('form-keranjang');
                            const harga = {{ $product->price }};
                            const hitung = () => {
                                let satuan = harga;
                                form.querySelectorAll('.addon:checked').forEach(a => satuan += Number(a.dataset.price));
                                const qty = Math.max(1, Number(form.qty.value) || 1);
                                document.getElementById('total-harga').textContent =
                                    'Rp' + (satuan * qty).toLocaleString('id-ID');
                            };
                            form.addEventListener('input', hitung);
                            hitung();
                        })();
                    </script>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

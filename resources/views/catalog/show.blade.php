@extends('layouts.app')
@section('title', $product->name)

@include('catalog._transisi')

@php
    [$latar, $teks] = $product->warna;
    // Nama besar di belakang gelas: kata pertama, atau dua kata kalau terlalu pendek ("Sea Salt", "Cafe Latte")
    $kata = implode(' ', array_slice(explode(' ', $product->name), 0, mb_strlen(Str::before($product->name, ' ')) < 5 ? 2 : 1));
@endphp

@section('content')
<a href="{{ route('home') }}#menu" class="kembali">&larr; Kembali ke menu</a>

<div class="detail">
    {{-- Foto bawaan (seed-) berlatar transparan. Foto unggahan admin biasanya tidak, jadi memakai bingkai biasa --}}
    @if (str_starts_with((string) $product->image, 'products/seed-'))
        <div class="panggung" style="--latar: {{ $latar }}; --teks: {{ $teks }}; --jumlah-huruf: {{ mb_strlen($kata) }}">
            <span class="panggung-kata" aria-hidden="true">{{ $kata }}</span>
            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="panggung-cup" width="500" height="500">
        </div>
    @else
        @include('partials.foto', ['produk' => $product, 'malas' => false])
    @endif

    <div>
        <div>
            <div>
                <span class="text-muted">{{ $product->category?->name }}</span>
                <h1>{{ $product->name }}</h1>
                <div class="harga-besar">Rp{{ number_format($product->price, 0, ',', '.') }}</div>

                @if ($product->description)
                    <p class="text-muted mt-3 mb-0">{{ $product->description }}</p>
                @endif

                <dl class="fakta">
                    <div><dt>Tingkat gula</dt><dd>{{ $product->sugar_level }}%</dd></div>
                    <div>
                        <dt>Stok</dt>
                        <dd>
                            @if ($product->stock > 0)
                                <span class="text-success">Tersedia ({{ $product->stock }})</span>
                            @else
                                <span class="text-danger">Habis</span>
                            @endif
                        </dd>
                    </div>
                </dl>

                @if ($product->stock < 1)
                    <button class="btn btn-secondary w-100" disabled>Stok habis, tidak bisa dipesan</button>
                @elseif (! auth()->check())
                    <a href="{{ route('login') }}" class="btn btn-dev btn-lg w-100">Masuk untuk memesan</a>
                @elseif (! auth()->user()->hasRole('pelanggan'))
                    <div class="alert alert-secondary mb-0 small">Pemesanan online hanya untuk akun pelanggan.</div>
                @else
                    <form method="POST" action="{{ route('cart.store', $product) }}" id="form-keranjang">
                        @csrf
                        <h2 class="h5 mb-3">Tambahan (opsional)</h2>
                        @forelse ($addons as $a)
                            <label class="pilihan" for="addon{{ $a->id }}">
                                <input class="form-check-input addon" type="checkbox" name="addons[]" value="{{ $a->id }}"
                                       id="addon{{ $a->id }}" data-price="{{ $a->price }}"
                                       @checked(in_array($a->id, old('addons', [])))>
                                <span class="isi">{{ $a->name }}</span>
                                <span class="text-muted">+Rp{{ number_format($a->price, 0, ',', '.') }}</span>
                            </label>
                        @empty
                            <p class="text-muted small">Belum ada add-on.</p>
                        @endforelse
                        @error('addons.*') <div class="text-danger small">{{ $message }}</div> @enderror

                        <div class="beli">
                            <div>
                                <label class="form-label d-block" for="qty">Jumlah</label>
                                <div class="jumlah">
                                    <button type="button" data-ubah="-1" aria-label="Kurangi">&minus;</button>
                                    <input type="number" id="qty" name="qty" min="1" max="{{ min(20, $product->stock) }}"
                                           value="{{ old('qty', 1) }}" required>
                                    <button type="button" data-ubah="1" aria-label="Tambah">+</button>
                                </div>
                            </div>
                            <div class="text-end">
                                <span class="text-muted d-block">Total</span>
                                <span id="total-harga" aria-live="polite">Rp{{ number_format($product->price, 0, ',', '.') }}</span>
                            </div>
                        </div>
                        @error('qty') <div class="text-danger small">{{ $message }}</div> @enderror

                        <button class="btn btn-dev btn-lg w-100">Tambah ke Keranjang</button>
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

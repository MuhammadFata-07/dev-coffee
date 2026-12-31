@extends('layouts.app')
@section('title', 'Checkout')

@section('content')
<h1 class="h3 mb-3">Checkout</h1>

<form method="POST" action="{{ route('checkout.store') }}" id="form-checkout">
    @csrf
    <div class="row g-4">
        {{-- Data pesanan --}}
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 mb-3">Jenis pesanan</h2>
                    @foreach (['pickup' => 'Ambil di kedai (pickup)', 'dine_in' => 'Minum di tempat (dine in)'] as $value => $label)
                        <label class="pilihan" for="{{ $value }}">
                            <input class="form-check-input" type="radio" name="order_type" id="{{ $value }}" value="{{ $value }}"
                                   @checked(old('order_type', 'pickup') === $value)>
                            <span class="isi">{{ $label }}</span>
                        </label>
                    @endforeach
                    @error('order_type') <div class="text-danger small">{{ $message }}</div> @enderror

                    <div id="box-meja" class="mt-2">
                        <label class="form-label" for="table_no">Nomor meja</label>
                        <input type="text" id="table_no" name="table_no" maxlength="10" value="{{ old('table_no') }}"
                               class="form-control @error('table_no') is-invalid @enderror" placeholder="Contoh: 5">
                        @error('table_no') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <h2 class="h5 mt-4 mb-3">Catatan (opsional)</h2>
                    <textarea name="notes" rows="2" maxlength="255" aria-label="Catatan" class="form-control @error('notes') is-invalid @enderror"
                              placeholder="Contoh: es sedikit, tanpa sedotan">{{ old('notes') }}</textarea>
                    @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror

                    <h2 class="h5 mt-4 mb-3">Metode pembayaran</h2>
                    @php
                        $metode = [
                            'tunai'    => ['Tunai', 'Bayar langsung di kasir saat mengambil pesanan.'],
                            'qris'     => ['QRIS', 'Scan QRIS kedai, lalu unggah bukti pembayaran.'],
                            'transfer' => ['Transfer bank', 'Transfer ke rekening kedai, lalu unggah bukti pembayaran.'],
                        ];
                    @endphp
                    @foreach ($metode as $value => [$label, $info])
                        <label class="pilihan" for="pm-{{ $value }}">
                            <input class="form-check-input" type="radio" name="payment_method" id="pm-{{ $value }}" value="{{ $value }}"
                                   @checked(old('payment_method', 'tunai') === $value)>
                            <span class="isi"><strong>{{ $label }}</strong><small>{{ $info }}</small></span>
                        </label>
                    @endforeach
                    @error('payment_method') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        {{-- Ringkasan --}}
        <div class="col-lg-5">
            <div class="card ringkasan">
                <div class="card-body p-4">
                    <h2 class="h5 mb-3">Ringkasan pesanan</h2>
                    <ul class="list-unstyled mb-3">
                        @foreach ($lines as $line)
                            <li class="d-flex justify-content-between border-bottom py-2">
                                <div>
                                    <div>{{ $line->qty }} &times; {{ $line->product->name }}</div>
                                    @if ($line->addons->isNotEmpty())
                                        <small class="text-muted">+ {{ $line->addons->pluck('name')->join(', ') }}</small>
                                    @endif
                                </div>
                                <span>Rp{{ number_format($line->subtotal, 0, ',', '.') }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="total-baris mb-3">
                        <span>Total</span><span>Rp{{ number_format($total, 0, ',', '.') }}</span>
                    </div>
                    <button class="btn btn-dev btn-lg w-100" id="btn-pesan">Buat Pesanan</button>
                    <a href="{{ route('cart.index') }}" class="btn btn-outline-secondary w-100 mt-2">&larr; Kembali ke keranjang</a>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
    (function () {
        const form = document.getElementById('form-checkout');
        const boxMeja = document.getElementById('box-meja');

        // Kolom nomor meja hanya tampil untuk dine in
        const aturMeja = () => {
            const dineIn = form.querySelector('input[name="order_type"]:checked')?.value === 'dine_in';
            boxMeja.style.display = dineIn ? '' : 'none';
            form.table_no.required = dineIn;
        };
        form.querySelectorAll('input[name="order_type"]').forEach(r => r.addEventListener('change', aturMeja));
        aturMeja();

        // Cegah pesanan dobel karena tombol diklik berkali-kali
        form.addEventListener('submit', () => {
            const btn = document.getElementById('btn-pesan');
            btn.disabled = true;
            btn.textContent = 'Memproses...';
        });
    })();
</script>
@endsection

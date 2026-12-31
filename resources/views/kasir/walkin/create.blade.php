@extends('layouts.app')
@section('title', 'Pesanan Walk-in')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Input Pesanan Walk-in</h3>
    <a href="{{ route('kasir.orders.index') }}" class="btn btn-outline-secondary">&larr; Pesanan Masuk</a>
</div>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('kasir.walkin.store') }}" id="form-walkin">
    @csrf
    <div class="row g-3">
        {{-- Daftar menu --}}
        <div class="col-lg-8">
            @foreach ($categories as $cat)
                <div class="card shadow-sm mb-3">
                    <div class="card-header bg-white fw-semibold">{{ $cat->name }}</div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0 tabel-walkin">
                            <tbody>
                            @foreach ($cat->products as $p)
                                <tr class="{{ $p->stock < 1 ? 'table-light text-muted' : '' }}">
                                    <td style="min-width: 180px;">
                                        <div class="fw-semibold">{{ $p->name }}</div>
                                        <small class="text-muted">Rp{{ number_format($p->price, 0, ',', '.') }}
                                            &middot; gula {{ $p->sugar_level }}% &middot;
                                            {!! $p->stock > 0 ? 'stok ' . $p->stock : '<span class="text-danger">habis</span>' !!}</small>
                                    </td>
                                    <td>
                                        @foreach ($addons as $a)
                                            <div class="form-check form-check-inline small mb-0">
                                                <input class="form-check-input addon" type="checkbox"
                                                       name="items[{{ $p->id }}][addons][]" value="{{ $a->id }}"
                                                       id="a{{ $p->id }}-{{ $a->id }}" data-price="{{ $a->price }}"
                                                       @checked(in_array($a->id, old('items.' . $p->id . '.addons', [])))
                                                       @disabled($p->stock < 1)>
                                                <label class="form-check-label" for="a{{ $p->id }}-{{ $a->id }}">{{ $a->name }}</label>
                                            </div>
                                        @endforeach
                                    </td>
                                    <td class="kolom-jumlah">
                                        <div class="jumlah">
                                        <button type="button" data-ubah="-1" aria-label="Kurangi {{ $p->name }}" @disabled($p->stock < 1)>&minus;</button>
                                        <input type="number" inputmode="numeric" aria-label="Jumlah {{ $p->name }}" name="items[{{ $p->id }}][qty]" min="0" max="{{ min(50, $p->stock) }}"
                                               value="{{ old('items.' . $p->id . '.qty', 0) }}" data-price="{{ $p->price }}"
                                               class="qty" @disabled($p->stock < 1)>
                                        <button type="button" data-ubah="1" aria-label="Tambah {{ $p->name }}" @disabled($p->stock < 1)>+</button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
            <p class="small text-muted">Add-on yang dicentang berlaku untuk semua jumlah pada menu tersebut.</p>
        </div>

        {{-- Data pelanggan + total --}}
        <div class="col-lg-4">
            <div class="card shadow-sm sticky-lg-top" style="top: 1rem;">
                <div class="card-body p-4">
                    <label class="form-label" for="customer_name">Nama pelanggan</label>
                    <input type="text" id="customer_name" name="customer_name" maxlength="100" value="{{ old('customer_name') }}"
                           class="form-control mb-3 @error('customer_name') is-invalid @enderror" required>

                    <label class="form-label d-block">Jenis pesanan</label>
                    <div class="d-flex gap-3 mb-2">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="order_type" id="w-pickup" value="pickup"
                                   @checked(old('order_type', 'pickup') === 'pickup')>
                            <label class="form-check-label" for="w-pickup">Bawa pulang</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="order_type" id="w-dine" value="dine_in"
                                   @checked(old('order_type') === 'dine_in')>
                            <label class="form-check-label" for="w-dine">Dine in</label>
                        </div>
                    </div>
                    <div id="box-meja" class="mb-3">
                        <input type="text" name="table_no" maxlength="10" value="{{ old('table_no') }}"
                               class="form-control @error('table_no') is-invalid @enderror" placeholder="Nomor meja">
                    </div>

                    <label class="form-label" for="notes">Catatan (opsional)</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="255" class="form-control mb-3">{{ old('notes') }}</textarea>

                    <label class="form-label" for="payment_method">Dibayar dengan</label>
                    <select id="payment_method" name="payment_method" class="form-select mb-3">
                        @foreach (['tunai' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'] as $v => $l)
                            <option value="{{ $v }}" @selected(old('payment_method', 'tunai') === $v)>{{ $l }}</option>
                        @endforeach
                    </select>

                    <div class="d-flex justify-content-between fs-5 fw-bold border-top pt-3 mb-3">
                        <span>Total</span><span id="total">Rp0</span>
                    </div>
                    <button class="btn btn-dev w-100" id="btn-simpan">Simpan &amp; Tandai Lunas</button>
                    <small class="text-muted d-block mt-2">Pesanan walk-in dianggap sudah dibayar di kasir dan langsung masuk status "Diproses".</small>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
    (function () {
        const form = document.getElementById('form-walkin');

        // Hitung total otomatis
        const hitung = () => {
            let total = 0;
            form.querySelectorAll('tr').forEach(tr => {
                const qtyInput = tr.querySelector('.qty');
                if (!qtyInput) return;
                const qty = Math.max(0, Number(qtyInput.value) || 0);
                let satuan = Number(qtyInput.dataset.price);
                tr.querySelectorAll('.addon:checked').forEach(a => satuan += Number(a.dataset.price));
                total += satuan * qty;
            });
            document.getElementById('total').textContent = 'Rp' + total.toLocaleString('id-ID');
        };

        // Nomor meja hanya untuk dine in
        const aturMeja = () => {
            const dine = form.querySelector('input[name="order_type"]:checked')?.value === 'dine_in';
            document.getElementById('box-meja').style.display = dine ? '' : 'none';
            form.table_no.required = dine;
        };

        form.addEventListener('input', hitung);
        form.querySelectorAll('input[name="order_type"]').forEach(r => r.addEventListener('change', aturMeja));
        form.addEventListener('submit', () => {
            const btn = document.getElementById('btn-simpan');
            btn.disabled = true;
            btn.textContent = 'Menyimpan...';
        });
        hitung();
        aturMeja();
    })();
</script>
@endsection

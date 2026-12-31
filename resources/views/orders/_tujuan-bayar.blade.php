{{-- Tujuan pembayaran: gambar QRIS atau nomor rekening. Butuh $order dan $pay --}}
@php
    $qris     = config('pembayaran.qris');
    $rekening = config('pembayaran.rekening');
    $adaQris  = $pay->method === 'qris' && is_file(public_path($qris));
    $adaRek   = $pay->method === 'transfer' && $rekening;
@endphp
<div class="tujuan-bayar">
    <div class="nominal">
        <span>Jumlah yang dibayar</span>
        <strong>Rp{{ number_format($order->total, 0, ',', '.') }}</strong>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-salin="{{ $order->total }}">Salin jumlah</button>
    </div>

    @if ($adaQris)
        <div class="qris"><img src="{{ asset($qris) }}" alt="Kode QRIS untuk pembayaran"></div>
        <div class="text-center">
            <a href="{{ asset($qris) }}" download="qris-dev-coffee.jpg" class="btn btn-outline-secondary">Simpan gambar QRIS</a>
            <p class="small text-muted mt-2 mb-0">Pindai kodenya, atau simpan gambarnya lalu buka dari aplikasi bank atau e-wallet.
                Masukkan jumlah di atas dan cek nama penerima sebelum membayar.</p>
        </div>
    @elseif ($adaRek)
        <dl class="rekening">
            @foreach ($rekening as $bank => $nomor)
                <div>
                    <dt>{{ $bank }}</dt>
                    <dd>{{ $nomor }}</dd>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-salin="{{ $nomor }}" aria-label="Salin nomor rekening {{ $bank }}">Salin</button>
                </div>
            @endforeach
        </dl>
        <p class="small text-muted mb-0">Pilih salah satu rekening, dan cek nama penerima sebelum mengirim.</p>
    @else
        <p class="mb-0">Tunjukkan nomor pesanan <strong>{{ $order->order_no }}</strong> ke kasir untuk membayar.</p>
    @endif
</div>

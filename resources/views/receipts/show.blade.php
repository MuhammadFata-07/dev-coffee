<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $order->order_no }} - Dev Coffee &amp; Drinks</title>
    <style>
        body { background: #F3EEE2; font-family: "Courier New", monospace; font-size: 13px; color: #222; }
        .struk { width: 300px; margin: 24px auto; background: #fff; padding: 16px; box-shadow: 0 1px 4px rgba(0,0,0,.15); }
        .tengah { text-align: center; }
        .garis { border-top: 1px dashed #555; margin: 8px 0; }
        .baris { display: flex; justify-content: space-between; gap: 8px; }
        .kecil { font-size: 11px; color: #555; }
        .tebal { font-weight: bold; }
        .aksi { text-align: center; margin: 12px auto; font-family: sans-serif; }
        .aksi button, .aksi a { background: #3F4F36; color: #fff; border: 0; padding: 8px 16px; border-radius: 6px;
                                text-decoration: none; font-size: 14px; cursor: pointer; margin: 0 4px; }
        .aksi a { background: #888; }
        @media print {
            body { background: #fff; }
            .struk { box-shadow: none; margin: 0; width: 58mm; padding: 0; }
            .aksi { display: none; }
        }
    </style>
</head>
<body>
@php $metodeLabel = ['tunai' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer']; @endphp

<div class="struk">
    <div class="tengah">
        <div class="tebal" style="font-size: 16px;">DEV COFFEE &amp; DRINKS</div>
        <div class="kecil">Pudi Hilir</div>
    </div>
    <div class="garis"></div>

    <div class="baris"><span>No</span><span>{{ $order->order_no }}</span></div>
    <div class="baris"><span>Tanggal</span><span>{{ $order->ordered_at->format('d/m/Y H:i') }}</span></div>
    <div class="baris"><span>Pelanggan</span><span>{{ $order->user?->name ?? $order->customer_name ?? '-' }}</span></div>
    <div class="baris"><span>Jenis</span><span>{{ $order->order_type === 'dine_in' ? 'Dine in / Meja ' . $order->table_no : 'Bawa pulang' }}</span></div>
    <div class="garis"></div>

    @foreach ($order->items as $item)
        <div>{{ $item->product?->name }}</div>
        <div class="baris">
            <span>&nbsp;&nbsp;{{ $item->qty }} x {{ number_format($item->unit_price, 0, ',', '.') }}</span>
            <span>{{ number_format($item->unit_price * $item->qty, 0, ',', '.') }}</span>
        </div>
        @foreach ($item->addons as $ad)
            <div class="baris kecil">
                <span>&nbsp;&nbsp;+ {{ $ad->addon?->name }} {{ $item->qty }} x {{ number_format($ad->price, 0, ',', '.') }}</span>
                <span>{{ number_format($ad->price * $item->qty, 0, ',', '.') }}</span>
            </div>
        @endforeach
    @endforeach

    <div class="garis"></div>
    <div class="baris tebal" style="font-size: 15px;"><span>TOTAL</span><span>Rp{{ number_format($order->total, 0, ',', '.') }}</span></div>
    <div class="baris"><span>Bayar</span><span>{{ $metodeLabel[$order->payment->method] ?? $order->payment->method }}</span></div>
    <div class="baris"><span>Status</span><span>LUNAS</span></div>
    @if ($order->payment->paid_at)
        <div class="baris kecil"><span>Dibayar</span><span>{{ $order->payment->paid_at->format('d/m/Y H:i') }}</span></div>
    @endif
    @if ($order->payment->verifier)
        <div class="baris kecil"><span>Kasir</span><span>{{ $order->payment->verifier->name }}</span></div>
    @endif
    @if ($order->notes)
        <div class="garis"></div>
        <div class="kecil">Catatan: {{ $order->notes }}</div>
    @endif
    <div class="garis"></div>
    <div class="tengah kecil">Terima kasih sudah memesan di Dev Coffee!</div>
</div>

<div class="aksi">
    <button onclick="window.print()">Cetak / Simpan PDF</button>
    <a href="{{ url()->previous() }}">Kembali</a>
</div>
</body>
</html>

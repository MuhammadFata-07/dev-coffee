@extends('layouts.app')
@section('title', 'Laporan Penjualan')

@section('content')
@php
    $rp = fn ($n) => 'Rp' . number_format((int) $n, 0, ',', '.');
    $metodeLabel = ['tunai' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'];
    $judulPeriode = $mode === 'bulanan'
        ? $awal->copy()->locale('id')->translatedFormat('F Y')
        : $awal->copy()->locale('id')->translatedFormat('l, d F Y');
@endphp

<style>
    @media print {
        nav, .no-print { display: none !important; }
        body { background: #fff !important; }
        .card { box-shadow: none !important; border: 1px solid #ccc !important; }
    }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h3 class="mb-0">Laporan Penjualan {{ $mode === 'bulanan' ? 'Bulanan' : 'Harian' }}</h3>
        <span class="text-muted">{{ $judulPeriode }}</span>
    </div>
    <button onclick="window.print()" class="btn btn-outline-dark no-print">Cetak / Simpan PDF</button>
</div>

{{-- Filter --}}
<div class="card shadow-sm mb-3 no-print">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <form method="GET" class="col-md-6 d-flex gap-2 align-items-end">
                <input type="hidden" name="mode" value="harian">
                <div class="flex-grow-1">
                    <label class="form-label small mb-1" for="tanggal">Laporan harian</label>
                    <input type="date" id="tanggal" name="tanggal" class="form-control"
                           value="{{ $mode === 'harian' ? $awal->format('Y-m-d') : now()->format('Y-m-d') }}">
                </div>
                <button class="btn {{ $mode === 'harian' ? 'btn-dev' : 'btn-outline-dark' }}">Tampilkan</button>
            </form>
            <form method="GET" class="col-md-6 d-flex gap-2 align-items-end">
                <input type="hidden" name="mode" value="bulanan">
                <div class="flex-grow-1">
                    <label class="form-label small mb-1" for="bulan">Laporan bulanan</label>
                    <input type="month" id="bulan" name="bulan" class="form-control"
                           value="{{ $mode === 'bulanan' ? $awal->format('Y-m') : now()->format('Y-m') }}">
                </div>
                <button class="btn {{ $mode === 'bulanan' ? 'btn-dev' : 'btn-outline-dark' }}">Tampilkan</button>
            </form>
        </div>
    </div>
</div>

{{-- Ringkasan --}}
<div class="row g-3 mb-3">
    @foreach ([
        ['Pendapatan', $rp($ringkasan['pendapatan'])],
        ['Jumlah pesanan', $ringkasan['pesanan'] . ' (' . $ringkasan['walkin'] . ' walk-in)'],
        ['Cangkir terjual', $ringkasan['cangkir']],
        ['Rata-rata per pesanan', $rp($ringkasan['rata2'])],
    ] as [$label, $nilai])
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">{{ $label }}</small>
                    <div class="fs-4 fw-bold" style="color: var(--dev-green);">{{ $nilai }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>
<p class="small text-muted">Dihitung dari pesanan yang sudah lunas dan tidak dibatalkan.
    Pesanan dibatalkan pada periode ini: {{ $ringkasan['dibatalkan'] }}.</p>

<div class="row g-3">
    {{-- Menu terlaris --}}
    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Menu Terlaris</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>#</th><th>Menu</th><th class="text-center">Terjual</th><th class="text-end">Pendapatan</th></tr>
                    </thead>
                    <tbody>
                    @php $maks = max(1, (int) $terlaris->max('terjual')); @endphp
                    @forelse ($terlaris as $i => $row)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td style="min-width: 180px;">
                                {{ $row->product?->name ?? 'Produk dihapus' }}
                                <div class="progress mt-1" style="height: 6px;">
                                    <div class="progress-bar" style="width: {{ round($row->terjual / $maks * 100) }}%; background: var(--dev-green);"></div>
                                </div>
                            </td>
                            <td class="text-center fw-semibold">{{ (int) $row->terjual }}</td>
                            <td class="text-end">{{ $rp($row->pendapatan) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">Belum ada penjualan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Per metode bayar --}}
    <div class="col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Per Metode Pembayaran</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Metode</th><th class="text-center">Pesanan</th><th class="text-end">Total</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($perMetode as $m)
                        <tr>
                            <td>{{ $metodeLabel[$m->method] ?? $m->method }}</td>
                            <td class="text-center">{{ $m->jumlah }}</td>
                            <td class="text-end">{{ $rp($m->total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">-</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Rincian --}}
<div class="card shadow-sm mt-3">
    @if ($mode === 'bulanan')
        <div class="card-header bg-white fw-semibold">Rincian per Hari</div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Tanggal</th><th class="text-center">Pesanan</th><th class="text-end">Pendapatan</th></tr>
                </thead>
                <tbody>
                @forelse ($perHari as $h)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($h->tanggal)->locale('id')->translatedFormat('D, d M Y') }}</td>
                        <td class="text-center">{{ $h->jumlah }}</td>
                        <td class="text-end">{{ $rp($h->pendapatan) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-3">Belum ada penjualan bulan ini.</td></tr>
                @endforelse
                </tbody>
                @if ($perHari->isNotEmpty())
                    <tfoot>
                        <tr class="table-light fw-bold">
                            <td>Total</td><td class="text-center">{{ $ringkasan['pesanan'] }}</td>
                            <td class="text-end">{{ $rp($ringkasan['pendapatan']) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    @else
        <div class="card-header bg-white fw-semibold">Daftar Pesanan</div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Jam</th><th>No. pesanan</th><th>Pelanggan</th><th>Metode</th><th>Status</th><th class="text-end">Total</th></tr>
                </thead>
                <tbody>
                @forelse ($daftar as $o)
                    <tr>
                        <td>{{ $o->ordered_at->format('H:i') }}</td>
                        <td>{{ $o->order_no }}</td>
                        <td>{{ $o->user?->name ?? $o->customer_name ?? '-' }} @if (! $o->user_id)<small class="text-muted">(walk-in)</small>@endif</td>
                        <td>{{ $metodeLabel[$o->payment?->method] ?? '-' }}</td>
                        <td><span class="badge {{ $o->statusBadge() }}">{{ $o->statusLabel() }}</span></td>
                        <td class="text-end">{{ $rp($o->total) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">Belum ada penjualan pada tanggal ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

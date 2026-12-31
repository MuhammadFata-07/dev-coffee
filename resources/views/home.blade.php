@extends('layouts.app')
@section('title', 'Menu')

@include('catalog._transisi')

{{-- Bagian pembuka hanya di halaman pertama, bukan saat mencari atau menyaring --}}
@if (! request('q') && ! request('kategori') && $products->onFirstPage())
@section('pembuka')
<section class="pembuka">
    <div class="container">
        <h1>Pesan dulu, tinggal ambil di kedai</h1>
        <div>
            <p>Ada {{ $products->total() }} menu kopi dan non kopi, bisa juga diminum di tempat.</p>
            <a href="#menu" class="btn btn-dev">Lihat semua menu</a>
        </div>
    </div>
    @if ($etalase->isNotEmpty())
        <div class="etalase">
            @foreach ($etalase as $p)
                <a href="{{ route('catalog.show', $p) }}" @class(['panel', 'aktif' => $loop->first])
                   style="--latar: {{ $p->warna[0] }}; --teks: {{ $p->warna[1] }}">
                    <span class="panel-kata" aria-hidden="true">{{ Str::before($p->name, ' ') }}</span>
                    <span class="panel-cup"><img src="{{ $p->image_url }}" alt="" width="500" height="500"></span>
                    <span class="panel-info">
                        <span><strong>{{ $p->name }}</strong><span class="harga">Rp{{ number_format($p->price, 0, ',', '.') }}</span></span>
                        <span class="panel-tombol" aria-hidden="true">Lihat detail</span>
                    </span>
                </a>
            @endforeach
        </div>
    @endif
</section>
<section class="cara" aria-label="Cara memesan">
    <div class="container">
        <ol>
            <li>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M6 8h12l-1.5 13h-9zM5 5h14v3H5zM12 5l1-3h3"/></svg>
                <div><strong>Pilih minuman</strong> Tambah add-on sesuai selera</div>
            </li>
            <li>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M3 6h18v12H3zM3 10h18M7 14.5h4"/></svg>
                <div><strong>Bayar</strong> Tunai, QRIS, atau transfer</div>
            </li>
            <li>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M4 10v10h16V10M3 10l2-6h14l2 6zM9.5 20v-6h5v6"/></svg>
                <div><strong>Ambil atau duduk</strong> Pantau statusnya di Pesanan Saya</div>
            </li>
        </ol>
    </div>
</section>
@endsection
@endif

@section('content')
<div class="menu-atas" id="menu">
    <h2>{{ request('q') ? 'Hasil untuk "' . request('q') . '"' : 'Menu' }}</h2>
    <form method="GET" action="{{ route('home') }}" class="cari" role="search">
        @if (request('kategori'))
            <input type="hidden" name="kategori" value="{{ request('kategori') }}">
        @endif
        <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari menu, misal: latte" aria-label="Cari menu">
        <button aria-label="Cari">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M16.5 16.5 21 21"/></svg>
        </button>
    </form>
</div>

{{-- Filter kategori --}}
<nav class="saring" aria-label="Kategori">
    <a href="{{ route('home', request()->only('q')) }}#menu" @class(['aktif' => ! request('kategori')])>Semua</a>
    @foreach ($categories as $c)
        <a href="{{ route('home', array_merge(request()->only('q'), ['kategori' => $c->id])) }}#menu"
           @class(['aktif' => request('kategori') == $c->id])>{{ $c->name }}</a>
    @endforeach
    @if (request('q'))
        <a href="{{ route('home') }}#menu">Hapus pencarian</a>
    @endif
</nav>

{{-- Daftar produk --}}
@if ($products->isEmpty())
    <div class="kosong">
        <p>Menu tidak ditemukan. Coba kata lain, misalnya "latte" atau "matcha".</p>
        <a href="{{ route('home') }}" class="btn btn-dev">Lihat semua menu</a>
    </div>
@else
    <div class="daftar-menu">
        @foreach ($products as $p)
            <article @class(['menu', 'habis' => $p->stock < 1])>
                @include('partials.foto', ['produk' => $p])
                @if ($p->stock < 1)
                    <span class="badge text-bg-danger tanda">Habis</span>
                @endif
                <h3><a href="{{ route('catalog.show', $p) }}">{{ $p->name }}</a></h3>
                <div class="rinci">
                    <span>{{ $p->category?->name }}, gula {{ $p->sugar_level }}%</span>
                    <span class="harga">Rp{{ number_format($p->price, 0, ',', '.') }}</span>
                </div>
            </article>
        @endforeach
    </div>
@endif

<div class="mt-5">{{ $products->fragment('menu')->links() }}</div>
@endsection

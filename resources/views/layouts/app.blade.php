<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#263220">
    <title>@yield('title', 'DevOrder') - Dev Coffee &amp; Drinks</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=bricolage-grotesque:600,700|instrument-sans:400,500,600,700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/dev-coffee.css') }}?v={{ @filemtime(public_path('css/dev-coffee.css')) }}" rel="stylesheet">
    @stack('head')
</head>
<body>
<a class="lewati" href="#isi">Langsung ke isi</a>

<header class="nav-dev">
    <div class="container">
        <a class="merek" href="{{ route('home') }}">
            @include('partials.logo')
            <small>Coffee<br>&amp; Drinks</small>
        </a>
        @auth
            @if (auth()->user()->hasRole('pelanggan'))
                <a class="tautan {{ request()->routeIs('orders.*') ? 'aktif' : '' }}" href="{{ route('orders.index') }}"><span>Pesanan<span class="label-hp"> Saya</span></span></a>
                <a class="tautan {{ request()->routeIs('cart.*') ? 'aktif' : '' }}" href="{{ route('cart.index') }}" aria-label="Keranjang">
                    <svg class="ikon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M5 8h14l-1.2 12H6.200zM9 8V7a3 3 0 0 1 6 0v1"/></svg>
                    <span class="label-hp">Keranjang</span>
                    <span class="hitung">{{ app(\App\Services\Cart::class)->count() }}</span>
                </a>
            @endif
            @if (auth()->user()->hasRole('kasir'))
                <a class="tautan {{ request()->routeIs('kasir.*') ? 'aktif' : '' }}" href="{{ route('kasir.dashboard') }}">Kasir</a>
            @endif
            @if (auth()->user()->hasRole('admin'))
                <a class="tautan {{ request()->routeIs('admin.*') ? 'aktif' : '' }}" href="{{ route('admin.dashboard') }}">Admin</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="tautan" title="{{ auth()->user()->name }}">Keluar</button>
            </form>
        @else
            <a class="tautan" href="{{ route('login') }}">Masuk</a>
            <a class="tautan utama" href="{{ route('register') }}">Daftar</a>
        @endauth
    </div>
</header>

{{-- Menu cepat panel kasir dan admin --}}
@php
    $subnav = match (true) {
        request()->routeIs('admin.*') => ['admin.dashboard' => 'Ringkasan', 'admin.products.index' => 'Produk', 'admin.stock.index' => 'Harga & Stok', 'admin.categories.index' => 'Kategori', 'admin.users.index' => 'Pengguna', 'admin.reports.index' => 'Laporan'],
        request()->routeIs('kasir.*') => ['kasir.dashboard' => 'Ringkasan', 'kasir.orders.index' => 'Pesanan', 'kasir.payments.index' => 'Pembayaran', 'kasir.walkin.create' => 'Walk-in'],
        default => [],
    };
@endphp
@if ($subnav)
    <nav class="subnav" aria-label="Menu panel">
        <div class="container">
            @foreach ($subnav as $rute => $label)
                @php $cocok = str_ends_with($rute, 'dashboard') ? $rute : \Illuminate\Support\Str::beforeLast($rute, '.') . '.*'; @endphp
                <a href="{{ route($rute) }}" @class(['aktif' => request()->routeIs($cocok)]) @if (request()->routeIs($cocok)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>
    </nav>
@endif

@yield('pembuka')

<main class="container py-4" id="isi">
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="status">{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
    @endif

    @yield('content')
</main>

@unless ($subnav)
    <footer class="kaki">
        <div class="container">
            <div>
                @include('partials.logo')
                Dev Coffee &amp; Drinks, Pudi Hilir
            </div>
            <a href="{{ route('home') }}#menu">Lihat menu</a>
        </div>
    </footer>
@endunless

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/dev-coffee.js') }}?v={{ @filemtime(public_path('js/dev-coffee.js')) }}"></script>
</body>
</html>

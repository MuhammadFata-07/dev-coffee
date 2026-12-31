{{-- Berdiri sendiri (tanpa sesi dan database) supaya tetap tampil walau aplikasi sedang bermasalah --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#263220">
    <title>@yield('judul') - Dev Coffee &amp; Drinks</title>
    <link href="https://fonts.bunny.net/css?family=bricolage-grotesque:600,700|instrument-sans:400,500,600,700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/dev-coffee.css') }}?v={{ @filemtime(public_path('css/dev-coffee.css')) }}" rel="stylesheet">
</head>
<body>
<header class="nav-dev">
    <div class="container"><a class="merek" href="{{ url('/') }}" aria-label="Dev Coffee, ke halaman utama">@include('partials.logo')<small>Coffee<br>&amp; Drinks</small></a></div>
</header>
<main class="container galat">
    <div>
        <h1>@yield('judul')</h1>
        <p>@yield('pesan')</p>
        <div class="d-flex flex-wrap gap-2">
            @yield('aksi')
            <a href="{{ url('/') }}#menu" class="btn btn-dev btn-lg">Lihat Menu</a>
        </div>
    </div>
    <img src="{{ asset('images/hero-americano.png') }}" alt="">
</main>
</body>
</html>

@extends('layouts.app')
@section('title', 'Panel Admin')

@section('content')
<h3 class="mb-3">Panel Admin</h3>
<div class="row g-3">
    <div class="col-md-4">
        <a href="{{ route('admin.users.index') }}" class="card shadow-sm text-decoration-none h-100">
            <div class="card-body">
                <h5 class="card-title text-dark">Kelola Pengguna</h5>
                <p class="card-text text-muted mb-0">Akun admin, kasir, dan daftar pelanggan.</p>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="{{ route('admin.categories.index') }}" class="card shadow-sm text-decoration-none h-100">
            <div class="card-body">
                <h5 class="card-title text-dark">Kelola Kategori</h5>
                <p class="card-text text-muted mb-0">Kategori produk: Coffee, Non Coffee, dan lainnya.</p>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="{{ route('admin.products.index') }}" class="card shadow-sm text-decoration-none h-100">
            <div class="card-body">
                <h5 class="card-title text-dark">Kelola Produk</h5>
                <p class="card-text text-muted mb-0">Menu minuman: harga, stok, tingkat gula, dan foto.</p>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="{{ route('admin.stock.index') }}" class="card shadow-sm text-decoration-none h-100">
            <div class="card-body">
                <h5 class="card-title text-dark">Harga &amp; Stok</h5>
                <p class="card-text text-muted mb-0">Ubah harga, tambah/kurangi stok, dan lihat riwayat stok.</p>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="{{ route('admin.reports.index') }}" class="card shadow-sm text-decoration-none h-100">
            <div class="card-body">
                <h5 class="card-title text-dark">Laporan Penjualan</h5>
                <p class="card-text text-muted mb-0">Pendapatan harian/bulanan, metode bayar, dan menu terlaris.</p>
            </div>
        </a>
    </div>
</div>
@endsection
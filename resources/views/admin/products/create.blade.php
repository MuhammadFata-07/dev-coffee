@extends('layouts.app')
@section('title', 'Tambah Produk')

@section('content')
<h3 class="mb-3">Tambah Produk</h3>
<div class="card shadow-sm">
    <div class="card-body p-4">
        <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
            @csrf
            @include('admin.products._form', ['product' => null])
        </form>
    </div>
</div>
@endsection
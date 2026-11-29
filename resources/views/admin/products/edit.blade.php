@extends('layouts.app')
@section('title', 'Ubah Produk')

@section('content')
<h3 class="mb-3">Ubah Produk: {{ $product->name }}</h3>
<div class="card shadow-sm">
    <div class="card-body p-4">
        <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('admin.products._form')
        </form>
    </div>
</div>
@endsection
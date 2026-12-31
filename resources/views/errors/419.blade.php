@extends('errors.dasar')
@section('judul', 'Sesi sudah berakhir')
@section('pesan', 'Halaman terlalu lama terbuka. Kembali, muat ulang halamannya, lalu coba lagi.')
@section('aksi')
<a href="{{ url()->previous() }}" class="btn btn-outline-secondary btn-lg">Kembali</a>
@endsection

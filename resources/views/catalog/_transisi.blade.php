{{-- Foto gelas berpindah halus antara beranda dan detail. Gayanya ada di dev-coffee.css bagian "Perpindahan ke detail".
     Hanya untuk dua halaman ini. Browser lama tetap pindah halaman seperti biasa --}}
@push('head')
<style>
    @media (prefers-reduced-motion: no-preference) {
        @view-transition { navigation: auto; }
    }
</style>
@endpush

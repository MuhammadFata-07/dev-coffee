{{-- Foto minuman di atas latar yang warnanya mengikuti rasa. Pakai: @include('partials.foto', ['produk' => $p]) --}}
@php
    $nama = mb_strtolower($produk?->name ?? '');
    $rasa = match (true) {
        str_contains($nama, 'matcha') => 'matcha',
        str_contains($nama, 'choco') || str_contains($nama, 'cokelat') => 'cokelat',
        str_contains($nama, 'caramel') || str_contains($nama, 'butterscotch') || str_contains($nama, 'aren') => 'karamel',
        str_contains($nama, 'vanilla') || str_contains($nama, 'spanish') => 'vanila',
        str_contains($nama, 'americano') || str_contains($nama, 'espresso') => 'hitam',
        default => 'latte',
    };
@endphp
<div class="rasa rasa-{{ $rasa }}">
    @if ($produk?->image_url)
        <img src="{{ $produk->image_url }}" alt="{{ $produk->name }}" @if ($malas ?? true) loading="lazy" @endif>
    @else
        <span class="inisial" aria-hidden="true">{{ mb_strtoupper(mb_substr($produk?->name ?? '?', 0, 1)) }}</span>
    @endif
</div>

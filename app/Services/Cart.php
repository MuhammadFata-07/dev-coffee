<?php

namespace App\Services;

use App\Models\Addon;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Keranjang belanja yang disimpan di session.
 *
 * Isi session 'cart':
 * [
 *   '5-1_3' => ['product_id' => 5, 'qty' => 2, 'addon_ids' => [1, 3]],
 * ]
 * Kunci baris = id produk + id add-on, jadi produk yang sama dengan add-on berbeda
 * menjadi baris terpisah. Harga TIDAK disimpan di session, selalu dihitung ulang dari database.
 */
class Cart
{
    // Batas jumlah untuk satu baris keranjang
    public const MAKS_PER_ITEM = 20;

    private const SESSION_KEY = 'cart';

    public function raw(): array
    {
        return session(self::SESSION_KEY, []);
    }

    public function isEmpty(): bool
    {
        return empty($this->raw());
    }

    // Jumlah total cangkir (untuk badge di navbar)
    public function count(): int
    {
        return (int) collect($this->raw())->sum('qty');
    }

    public static function makeKey(int $productId, array $addonIds): string
    {
        $addonIds = array_map('intval', $addonIds);
        sort($addonIds);

        return $productId . '-' . implode('_', $addonIds);
    }

    // Total qty sebuah produk di keranjang (semua variasi add-on), kecuali baris $exceptKey
    public function qtyOfProduct(int $productId, ?string $exceptKey = null): int
    {
        return (int) collect($this->raw())
            ->filter(fn ($line, $key) => (int) $line['product_id'] === $productId && $key !== $exceptKey)
            ->sum('qty');
    }

    // Jumlah yang sudah ada untuk produk + add-on yang persis sama
    public function qtyOfLine(int $productId, array $addonIds): int
    {
        return (int) ($this->raw()[self::makeKey($productId, $addonIds)]['qty'] ?? 0);
    }

    public function add(int $productId, int $qty, array $addonIds): void
    {
        $cart = $this->raw();
        $key  = self::makeKey($productId, $addonIds);

        if (isset($cart[$key])) {
            $cart[$key]['qty'] += $qty;
        } else {
            $cart[$key] = [
                'product_id' => $productId,
                'qty'        => $qty,
                'addon_ids'  => array_values(array_map('intval', $addonIds)),
            ];
        }

        session([self::SESSION_KEY => $cart]);
    }

    public function updateQty(string $key, int $qty): void
    {
        $cart = $this->raw();

        if (isset($cart[$key])) {
            $cart[$key]['qty'] = $qty;
            session([self::SESSION_KEY => $cart]);
        }
    }

    public function remove(string $key): void
    {
        $cart = $this->raw();
        unset($cart[$key]);
        session([self::SESSION_KEY => $cart]);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /**
     * Baris keranjang lengkap dengan data terbaru dari database.
     * Setiap baris: key, product, addons, qty, unit_price, subtotal, problem (null kalau aman).
     */
    public function lines(): Collection
    {
        $raw = collect($this->raw());

        if ($raw->isEmpty()) {
            return collect();
        }

        $products = Product::whereIn('id', $raw->pluck('product_id'))->get()->keyBy('id');
        $addons   = Addon::whereIn('id', $raw->pluck('addon_ids')->flatten()->unique())->get()->keyBy('id');

        return $raw->map(function ($line, $key) use ($products, $addons, $raw) {
            $product    = $products->get($line['product_id']);
            $lineAddons = collect($line['addon_ids'])->map(fn ($id) => $addons->get($id))->filter();

            $unitPrice = ($product?->price ?? 0) + $lineAddons->sum('price');

            // Total qty produk ini di seluruh keranjang (untuk cek stok)
            $totalQtyProduct = $raw->where('product_id', $line['product_id'])->sum('qty');

            $problem = null;
            if (! $product || ! $product->is_active) {
                $problem = 'Menu ini sudah tidak tersedia. Hapus dari keranjang.';
            } elseif ($lineAddons->count() !== count($line['addon_ids']) || $lineAddons->contains(fn ($a) => ! $a->is_active)) {
                $problem = 'Ada add-on yang sudah tidak tersedia. Hapus lalu tambahkan ulang.';
            } elseif ($product->stock < $totalQtyProduct) {
                $problem = 'Stok tidak cukup (tersisa ' . $product->stock . ').';
            }

            return (object) [
                'key'        => $key,
                'product'    => $product,
                'addons'     => $lineAddons->values(),
                'qty'        => $line['qty'],
                'unit_price' => $unitPrice,
                'subtotal'   => $unitPrice * $line['qty'],
                'problem'    => $problem,
            ];
        })->values();
    }

    public function total(?Collection $lines = null): int
    {
        return (int) ($lines ?? $this->lines())->sum('subtotal');
    }
}

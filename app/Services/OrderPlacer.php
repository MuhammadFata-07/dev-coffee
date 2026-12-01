<?php

namespace App\Services;

use App\Models\Addon;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Membuat pesanan lengkap dalam SATU transaksi:
 * cek stok -> orders -> order_items -> order_item_addons -> kurangi stok + stock_logs -> payments.
 *
 * Dipakai oleh input pesanan walk-in kasir (FR-12).
 * Hasil: objek Order kalau berhasil, atau teks alasan kalau gagal (tidak ada data yang tersimpan).
 */
class OrderPlacer
{
    /**
     * @param Collection $lines   baris: ['product_id' => int, 'qty' => int, 'addon_ids' => int[]]
     * @param array      $order   kolom tabel orders (user_id, customer_name, order_type, table_no, notes, status)
     * @param array      $payment kolom tabel payments (method, status, verified_by, paid_at)
     */
    public function place(Collection $lines, array $order, array $payment, ?int $actorId): Order|string
    {
        if ($lines->isEmpty()) {
            return 'Pilih minimal 1 menu.';
        }

        return DB::transaction(function () use ($lines, $order, $payment, $actorId) {
            // 1. Kunci produk agar stok tidak bentrok dengan pesanan online di saat yang sama
            $products = Product::whereIn('id', $lines->pluck('product_id')->unique())
                ->lockForUpdate()->get()->keyBy('id');
            $addons = Addon::whereIn('id', $lines->pluck('addon_ids')->flatten()->unique())
                ->where('is_active', true)->get()->keyBy('id');

            // 2. Cek semua item sebelum menulis apa pun
            foreach ($lines->groupBy('product_id') as $productId => $group) {
                $product = $products->get($productId);
                $qty     = (int) $group->sum('qty');

                if (! $product || ! $product->is_active) {
                    return 'Ada menu yang sudah tidak tersedia.';
                }
                if ($product->stock < $qty) {
                    return 'Stok ' . $product->name . ' tidak cukup (tersisa ' . $product->stock . ', dipesan ' . $qty . ').';
                }
            }
            foreach ($lines as $line) {
                foreach ($line['addon_ids'] as $addonId) {
                    if (! $addons->has($addonId)) {
                        return 'Ada add-on yang sudah tidak tersedia.';
                    }
                }
            }

            // 3. Total dari harga database
            $total = $lines->sum(function ($line) use ($products, $addons) {
                $addonTotal = collect($line['addon_ids'])->sum(fn ($id) => $addons[$id]->price);

                return ($products[$line['product_id']]->price + $addonTotal) * $line['qty'];
            });

            // 4. Pesanan
            $newOrder = Order::create(array_merge($order, [
                'order_no'   => $this->generateOrderNo(),
                'total'      => $total,
                'ordered_at' => now(),
            ]));

            // 5. Item + add-on (harga disalin saat ini)
            foreach ($lines as $line) {
                $product    = $products[$line['product_id']];
                $lineAddons = collect($line['addon_ids'])->map(fn ($id) => $addons[$id]);

                $item = $newOrder->items()->create([
                    'product_id' => $product->id,
                    'qty'        => $line['qty'],
                    'unit_price' => $product->price,
                    'subtotal'   => ($product->price + $lineAddons->sum('price')) * $line['qty'],
                ]);

                foreach ($lineAddons as $addon) {
                    $item->addons()->create(['addon_id' => $addon->id, 'price' => $addon->price]);
                }
            }

            // 6. Kurangi stok + riwayat stok
            foreach ($lines->groupBy('product_id') as $productId => $group) {
                $qty = (int) $group->sum('qty');
                $products[$productId]->update(['stock' => $products[$productId]->stock - $qty]);

                StockLog::create([
                    'product_id' => $productId,
                    'user_id'    => $actorId,
                    'change_qty' => -$qty,
                    'reason'     => 'pesanan',
                ]);
            }

            // 7. Pembayaran
            $newOrder->payment()->create(array_merge($payment, ['amount' => $total]));

            return $newOrder;
        });
    }

    // Contoh: DEV-20261202-K7Q2
    private function generateOrderNo(): string
    {
        do {
            $no = 'DEV-' . now()->format('Ymd') . '-' . Str::upper(Str::random(4));
        } while (Order::where('order_no', $no)->exists());

        return $no;
    }
}

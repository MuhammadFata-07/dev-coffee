<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    public const STATUS_MENUNGGU  = 'menunggu_pembayaran';
    public const STATUS_DIPROSES  = 'diproses';
    public const STATUS_SIAP      = 'siap';
    public const STATUS_SELESAI   = 'selesai';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    // Label + warna badge Bootstrap untuk tiap status
    public const STATUS_LABELS = [
        self::STATUS_MENUNGGU   => ['Menunggu pembayaran', 'text-bg-warning'],
        self::STATUS_DIPROSES   => ['Diproses', 'text-bg-primary'],
        self::STATUS_SIAP       => ['Siap diambil', 'text-bg-success'],
        self::STATUS_SELESAI    => ['Selesai', 'text-bg-secondary'],
        self::STATUS_DIBATALKAN => ['Dibatalkan', 'text-bg-danger'],
    ];

    // Alur maju yang boleh diubah kasir (menunggu -> diproses lewat verifikasi pembayaran FR-10)
    public const NEXT_STATUS = [
        self::STATUS_DIPROSES => self::STATUS_SIAP,
        self::STATUS_SIAP     => self::STATUS_SELESAI,
    ];

    protected $fillable = [
        'order_no', 'user_id', 'customer_name', 'order_type',
        'table_no', 'status', 'total', 'notes', 'ordered_at',
    ];

    protected $casts = ['ordered_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status][0] ?? $this->status;
    }

    public function statusBadge(): string
    {
        return self::STATUS_LABELS[$this->status][1] ?? 'text-bg-light';
    }

    public function nextStatus(): ?string
    {
        return self::NEXT_STATUS[$this->status] ?? null;
    }

    // Pelanggan hanya boleh membatalkan selama belum dibayar
    public function canBeCancelledByCustomer(): bool
    {
        return $this->status === self::STATUS_MENUNGGU
            && $this->payment?->status !== Payment::STATUS_LUNAS;
    }

    // Kasir boleh membatalkan selama minuman belum siap
    public function canBeCancelledByStaff(): bool
    {
        return in_array($this->status, [self::STATUS_MENUNGGU, self::STATUS_DIPROSES]);
    }

    /**
     * Batalkan pesanan + kembalikan stok + catat stock_logs 'pembatalan', dalam satu transaksi.
     * Mengembalikan null kalau berhasil, atau teks alasan kalau gagal.
     */
    public function cancelAndRestock(?int $userId, bool $byStaff): ?string
    {
        return DB::transaction(function () use ($userId, $byStaff) {
            $order = self::whereKey($this->id)->lockForUpdate()->first();
            $order->load('payment', 'items');

            $boleh = $byStaff ? $order->canBeCancelledByStaff() : $order->canBeCancelledByCustomer();
            if (! $boleh) {
                return 'Pesanan ' . $order->order_no . ' sudah tidak bisa dibatalkan (status: ' . $order->statusLabel() . ').';
            }

            foreach ($order->items->groupBy('product_id') as $productId => $items) {
                $qty = (int) $items->sum('qty');

                // withTrashed: produk yang sudah diarsipkan tetap dikembalikan stoknya
                $product = Product::withTrashed()->whereKey($productId)->lockForUpdate()->first();
                if ($product) {
                    $product->update(['stock' => $product->stock + $qty]);
                }

                StockLog::create([
                    'product_id' => $productId,
                    'user_id'    => $userId,
                    'change_qty' => $qty,
                    'reason'     => 'pembatalan',
                ]);
            }

            $order->update(['status' => self::STATUS_DIBATALKAN]);
            $this->refresh();

            return null;
        });
    }
}

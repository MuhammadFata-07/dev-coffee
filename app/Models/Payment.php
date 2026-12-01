<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_LUNAS    = 'lunas';
    public const STATUS_DITOLAK  = 'ditolak';

    protected $fillable = [
        'order_id', 'verified_by', 'method', 'amount',
        'proof_image', 'status', 'paid_at',
    ];

    protected $casts = ['paid_at' => 'datetime'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // QRIS dan transfer wajib unggah bukti, tunai tidak
    public function needsProof(): bool
    {
        return in_array($this->method, ['qris', 'transfer']);
    }
}

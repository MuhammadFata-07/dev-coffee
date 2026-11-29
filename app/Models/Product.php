<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use SoftDeletes;

    // Pilihan tingkat gula (%) sesuai laporan
    public const SUGAR_LEVELS = [0, 4, 8, 12];

    protected $fillable = [
        'category_id', 'name', 'description', 'image',
        'price', 'stock', 'sugar_level', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function stockLogs()
    {
        return $this->hasMany(StockLog::class);
    }

    // Pakai di view: $product->image_url (null kalau belum ada foto)
    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }
}
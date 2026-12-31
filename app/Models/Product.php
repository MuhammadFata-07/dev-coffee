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

    // [warna latar, warna teks] di etalase dan halaman detail, diambil dari warna minumannya
    private const WARNA = [
        'Americano'                   => ['#7A2E1C', '#F3EEE2'],
        'Butterscotch Latte'          => ['#D9962F', '#2A2118'],
        'Cafe Latte'                  => ['#6B4A32', '#F3EEE2'],
        'Caramel Latte'               => ['#A5560F', '#F3EEE2'],
        'Chocolate Hazelnut'          => ['#E2C3A0', '#2A2118'],
        'Chocolate Latte'             => ['#D3A18A', '#2A2118'],
        'Hazelnut Latte'              => ['#8A5A34', '#F3EEE2'],
        'Kopi Susu Gula Aren'         => ['#DDB27C', '#2A2118'],
        'Matcha Latte'                => ['#59732A', '#F3EEE2'],
        'Matcha Salt Butter Cream'    => ['#C9CF9A', '#2A2118'],
        'Salted Caramel Chocolate'    => ['#C08A5E', '#2A2118'],
        'Salted Caramel Latte'        => ['#9C5222', '#F3EEE2'],
        'Sea Salt Butterscotch Latte' => ['#7F9BA3', '#2A2118'],
        'Spanish Latte'               => ['#8C3B1E', '#F3EEE2'],
        'Vanilla Latte'               => ['#E6CC96', '#2A2118'],
    ];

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

    // Pakai di view: [$latar, $teks] = $product->warna (menu baru memakai hijau Dev Coffee)
    public function getWarnaAttribute(): array
    {
        return self::WARNA[$this->name] ?? ['#3F4F36', '#F3EEE2'];
    }
}
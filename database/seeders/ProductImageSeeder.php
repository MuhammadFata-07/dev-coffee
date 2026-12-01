<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Memasang foto awal 15 menu Dev Coffee.
 *
 * Sumber foto: database/seeders/images/products/{slug-nama-menu}.png (ikut tersimpan di Git).
 * Foto disalin ke storage/app/public/products lalu dipasang ke kolom products.image.
 * Produk yang fotonya sudah diganti admin lewat menu Kelola Produk TIDAK ditimpa.
 */
class ProductImageSeeder extends Seeder
{
    public function run(): void
    {
        $folder  = database_path('seeders/images/products');
        $dipasang = 0;

        foreach (Product::withTrashed()->get() as $product) {
            $slug   = Str::slug($product->name);
            $sumber = $folder . DIRECTORY_SEPARATOR . $slug . '.png';
            $tujuan = 'products/seed-' . $slug . '.png';

            if (! file_exists($sumber)) {
                continue; // menu tambahan tanpa foto bawaan
            }

            // Jangan timpa foto yang sudah diunggah admin sendiri
            if ($product->image && $product->image !== $tujuan) {
                continue;
            }

            Storage::disk('public')->put($tujuan, file_get_contents($sumber));
            $product->update(['image' => $tujuan]);
            $dipasang++;
        }

        $this->command?->info("Foto produk dipasang: {$dipasang}");
    }
}

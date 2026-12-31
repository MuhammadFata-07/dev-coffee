<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

class ProductImageController extends Controller
{
    // Mengalirkan foto produk dari Vercel Blob. Nama file selalu unik, jadi aman disimpan lama di cache.
    public function __invoke(string $file)
    {
        $path = 'products/' . $file;
        $disk = Storage::disk('public');

        abort_unless($disk->exists($path), 404);

        $isi = $disk->get($path);

        return response($isi, 200, [
            'Content-Type'           => (new \finfo(FILEINFO_MIME_TYPE))->buffer($isi),
            'Cache-Control'          => 'public, max-age=86400, s-maxage=2592000',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

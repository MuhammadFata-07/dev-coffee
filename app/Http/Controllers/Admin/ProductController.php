<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('category')->orderBy('name');

        // status: aktif | nonaktif | arsip (produk yang sudah di-soft-delete)
        if ($request->status === 'arsip') {
            $query->onlyTrashed();
        } elseif ($request->status === 'aktif') {
            $query->where('is_active', true);
        } elseif ($request->status === 'nonaktif') {
            $query->where('is_active', false);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('q')) {
            $query->where('name', 'like', '%' . $request->q . '%');
        }

        $products   = $query->paginate(10)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.products.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        DB::transaction(function () use ($data) {
            $product = Product::create($data);

            // Stok awal dicatat ke riwayat stok
            if ($product->stock > 0) {
                $product->stockLogs()->create([
                    'user_id'    => auth()->id(),
                    'change_qty' => $product->stock,
                    'reason'     => 'penyesuaian',
                ]);
            }
        });

        return redirect()->route('admin.products.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product)
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validateData($request, $product);

        if ($request->hasFile('image')) {
            $oldImage      = $product->image;
            $data['image'] = $request->file('image')->store('products', 'public');
        } elseif ($request->boolean('remove_image')) {
            $oldImage      = $product->image;
            $data['image'] = null;
        }

        DB::transaction(function () use ($product, $data) {
            $selisih = (int) $data['stock'] - $product->stock;

            $product->update($data);

            // Perubahan stok dicatat ke riwayat stok
            if ($selisih !== 0) {
                $product->stockLogs()->create([
                    'user_id'    => auth()->id(),
                    'change_qty' => $selisih,
                    'reason'     => 'penyesuaian',
                ]);
            }
        });

        // Hapus file foto lama setelah data tersimpan
        if (! empty($oldImage)) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('admin.products.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        // Produk yang pernah dipesan TIDAK dihapus permanen agar riwayat pesanan tetap utuh
        if ($product->orderItems()->exists()) {
            $product->update(['is_active' => false]);
            $product->delete(); // soft delete

            return redirect()->route('admin.products.index')
                ->with('success', 'Produk "' . $product->name . '" pernah dipesan, jadi dinonaktifkan dan diarsipkan (bukan dihapus permanen).');
        }

        $image = $product->image;
        $product->forceDelete();

        if ($image) {
            Storage::disk('public')->delete($image);
        }

        return redirect()->route('admin.products.index')
            ->with('success', 'Produk berhasil dihapus.');
    }

    public function restore(int $id)
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $product->restore(); // dipulihkan dalam keadaan nonaktif, aktifkan lewat menu Ubah

        return redirect()->route('admin.products.index')
            ->with('success', 'Produk "' . $product->name . '" berhasil dipulihkan (status masih nonaktif).');
    }

    private function validateData(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name'        => ['required', 'string', 'max:100', Rule::unique('products', 'name')->ignore($product?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'price'       => ['required', 'integer', 'min:1'],
            'stock'       => ['required', 'integer', 'min:0'],
            'sugar_level' => ['required', 'integer', Rule::in(Product::SUGAR_LEVELS)],
            'image'       => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.exists'   => 'Kategori tidak ditemukan.',
            'name.required'        => 'Nama produk wajib diisi.',
            'name.unique'          => 'Nama produk sudah digunakan.',
            'name.max'             => 'Nama produk maksimal 100 karakter.',
            'price.required'       => 'Harga wajib diisi.',
            'price.integer'        => 'Harga harus berupa angka bulat (rupiah).',
            'price.min'            => 'Harga harus lebih dari 0.',
            'stock.required'       => 'Stok wajib diisi.',
            'stock.integer'        => 'Stok harus berupa angka bulat.',
            'stock.min'            => 'Stok tidak boleh kurang dari 0.',
            'sugar_level.required' => 'Tingkat gula wajib dipilih.',
            'sugar_level.in'       => 'Tingkat gula hanya boleh 0%, 4%, 8%, atau 12%.',
            'image.image'          => 'File harus berupa gambar.',
            'image.mimes'          => 'Foto harus berformat JPG atau PNG.',
            'image.max'            => 'Ukuran foto maksimal 2 MB.',
        ]);

        // Checkbox tidak terkirim kalau tidak dicentang
        $data['is_active'] = $request->boolean('is_active');
        unset($data['image']);

        return $data;
    }
}
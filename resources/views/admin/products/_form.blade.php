<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label" for="name">Nama produk</label>
        <input type="text" id="name" name="name" value="{{ old('name', $product?->name) }}"
               class="form-control @error('name') is-invalid @enderror" maxlength="100" required autofocus>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="category_id">Kategori</label>
        <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
            <option value="">-- Pilih kategori --</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected(old('category_id', $product?->category_id) == $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label class="form-label" for="description">Deskripsi (opsional)</label>
        <textarea id="description" name="description" rows="3" maxlength="1000"
                  class="form-control @error('description') is-invalid @enderror">{{ old('description', $product?->description) }}</textarea>
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="price">Harga (Rp)</label>
        <input type="number" id="price" name="price" min="1" step="1" value="{{ old('price', $product?->price) }}"
               class="form-control @error('price') is-invalid @enderror" required>
        @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="stock">Stok</label>
        <input type="number" id="stock" name="stock" min="0" step="1" value="{{ old('stock', $product?->stock ?? 0) }}"
               class="form-control @error('stock') is-invalid @enderror" required>
        @error('stock') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <div class="form-text">Perubahan stok otomatis dicatat ke riwayat stok.</div>
    </div>

    <div class="col-md-4">
        <label class="form-label" for="sugar_level">Tingkat gula</label>
        <select id="sugar_level" name="sugar_level" class="form-select @error('sugar_level') is-invalid @enderror" required>
            @foreach (\App\Models\Product::SUGAR_LEVELS as $level)
                <option value="{{ $level }}" @selected(old('sugar_level', $product?->sugar_level ?? 0) == $level)>{{ $level }}%</option>
            @endforeach
        </select>
        @error('sugar_level') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-8">
        <label class="form-label" for="image">Foto produk (JPG/PNG, maks 2 MB{{ $product ? ', kosongkan kalau tidak diganti' : '' }})</label>
        <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png"
               class="form-control @error('image') is-invalid @enderror">
        @error('image') <div class="invalid-feedback">{{ $message }}</div> @enderror

        @if ($product?->image_url)
            <div class="d-flex align-items-center gap-3 mt-2">
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="rounded border"
                     style="width: 80px; height: 80px; object-fit: cover;">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image" value="1">
                    <label class="form-check-label" for="remove_image">Hapus foto ini</label>
                </div>
            </div>
        @endif
    </div>

    <div class="col-md-4 d-flex align-items-end">
        <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                   @checked(old('_token') ? old('is_active') : ($product?->is_active ?? true))>
            <label class="form-check-label" for="is_active">Tampilkan di katalog (aktif)</label>
        </div>
    </div>
</div>

<div class="mt-4">
    <button class="btn btn-dev">Simpan</button>
    <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Batal</a>
</div>
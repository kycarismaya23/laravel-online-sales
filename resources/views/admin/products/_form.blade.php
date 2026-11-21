@csrf

<div class="field">
    <label for="category_id">Kategori</label>
    <select id="category_id" name="category_id" required>
        <option value="">-- Pilih Kategori --</option>
        @foreach($categories as $category)
        <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id ?? '') == $category->id)>
            {{ $category->name }}
        </option>
        @endforeach
    </select>
    @error('category_id')<div class="error">{{ $message }}</div>@enderror
</div>

<div class="field">
    <label for="sku">SKU</label>
    <input id="sku" type="text" name="sku" value="{{ old('sku', $product->sku ?? '') }}" required>
    @error('sku')<div class="error">{{ $message }}</div>@enderror
</div>

<div class="field">
    <label for="name">Nama Produk</label>
    <input id="name" type="text" name="name" value="{{ old('name', $product->name ?? '') }}" required>
    @error('name')<div class="error">{{ $message }}</div>@enderror
</div>

<div class="field">
    <label for="description">Deskripsi</label>
    <textarea id="description" name="description" rows="4">{{ old('description', $product->description ?? '') }}</textarea>
    @error('description')<div class="error">{{ $message }}</div>@enderror
</div>

<div class="field">
    <label for="price">Harga (Rp)</label>
    <input id="price" type="number" name="price" min="0" step="100" value="{{ old('price', $product->price ?? 0) }}" required>
    @error('price')<div class="error">{{ $message }}</div>@enderror
</div>

<div class="field">
    <label for="image">Foto Produk</label>
    <input id="image" type="file" name="image" accept="image/*">
    @error('image')<div class="error">{{ $message }}</div>@enderror

    @if(!empty($product?->image))
    <div style="margin-top: 8px;">
        <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" style="max-width: 140px; border-radius: 6px;">
    </div>
    @endif
</div>

<div class="field">
    <label>
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true))>
        Aktif dijual di katalog
    </label>
</div>

<button type="submit" class="btn btn-primary">Simpan Produk</button>
<a href="{{ route('admin.products.index') }}" class="btn btn-outline">Kembali</a>
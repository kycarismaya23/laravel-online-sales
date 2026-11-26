<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Produk</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>

<body>
    <main class="container">
        <div class="section-heading">
            <div>
                <div class="eyebrow">Etalase Toko</div>
                <h2>Katalog Produk</h2>
            </div>
        </div>

        <nav class="filter-bar">
            <a href="{{ url('/') }}">Beranda</a>
            @if (Route::has('login'))
            <a href="{{ route('login') }}">Login</a>
            @endif
            @if (Route::has('register'))
            <a href="{{ route('register') }}">Register</a>
            @endif
        </nav>

        <form method="GET" action="{{ url()->current() }}" class="filter-bar">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama atau SKU...">
            <select name="category_id">
                <option value="">Semua Kategori</option>
                @if (isset($categories))
                @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) request('category_id')===(string) $category->id)>
                    {{ $category->name }}
                </option>
                @endforeach
                @endif
            </select>
            <button type="submit" class="btn">Filter</button>
        </form>

        <div class="product-grid">
            @forelse ($products ?? [] as $product)
            <article class="product-card">
                <div class="product-info">
                    <h3>
                        <a href="{{ url('/products/' . ($product->slug ?? $product->id)) }}">
                            {{ $product->name }}
                        </a>
                    </h3>
                    <p class="meta">
                        Kategori: {{ $product->category->name ?? 'Umum' }} | Stok: {{ $product->stock ?? 0 }}
                    </p>
                    <div class="price">
                        Rp {{ number_format($product->price ?? 0, 0, ',', '.') }}
                    </div>
                </div>
            </article>
            @empty
            <div class="card">
                <p>Belum ada produk tersedia.</p>
            </div>
            @endforelse
        </div>
    </main>
</body>

</html>
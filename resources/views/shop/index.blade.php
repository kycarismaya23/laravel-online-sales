'EOF'> resources/views/shop/index.blade.php
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Produk</title>
</head>

<body>
    <header>
        <h1>Katalog Produk</h1>
        <nav>
            <a href="{{ route('shop.index') }}">Beranda</a>
            @auth
            @if(auth()->user()->role === 'customer')
            <a href="{{ route('cart.index') }}">Keranjang</a>
            @endif
            <form action="{{ route('logout') }}" method="POST" style="display:inline;">
                @csrf
                <button type="submit">Logout ({{ auth()->user()->name }})</button>
            </form>
            @else
            <a href="{{ route('login') }}">Login</a>
            <a href="{{ route('register') }}">Register</a>
            @endauth
        </nav>
    </header>

    <main>
        <form action="{{ route('shop.index') }}" method="GET">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama atau SKU...">
            <select name="category">
                <option value="">Semua Kategori</option>
                @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected(request('category')==$category->id)>
                    {{ $category->name }}
                </option>
                @endforeach
            </select>
            <button type="submit">Filter</button>
        </form>

        <hr>

        @forelse($products as $product)
        <div style="border: 1px solid #ccc; padding: 12px; margin-bottom: 12px;">
            <h3><a href="{{ route('shop.show', $product->slug) }}">{{ $product->name }}</a></h3>
            <p>Kategori: {{ $product->category->name ?? '-' }} | Stok: {{ $product->stock }}</p>
            <p>Harga: Rp {{ number_format($product->price, 0, ',', '.') }}</p>

            @auth
            @if(auth()->user()->role === 'customer')
            <form action="{{ route('cart.store', $product) }}" method="POST">
                @csrf
                <input type="number" name="quantity" value="1" min="1" max="{{ max(1, $product->stock) }}">
                <button type="submit" @disabled($product->stock < 1)>Tambah ke Keranjang</button>
            </form>
            @endif
            @endauth
        </div>
        @empty
        <p>Belum ada produk tersedia.</p>
        @endforelse

        {{ $products->links() }}
    </main>
</body>

</html>
EOF
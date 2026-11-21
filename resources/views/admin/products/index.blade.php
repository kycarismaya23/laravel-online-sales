@extends('layouts.app')

@section('title', 'Kelola Produk')

@section('content')
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:16px;">
        <h1 style="margin:0;">Kelola Produk</h1>
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary">+ Tambah Produk</a>
    </div>

    <form method="GET" action="{{ route('admin.products.index') }}" style="display:flex; gap:8px; margin-bottom:16px; flex-wrap:wrap;">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama atau SKU...">
        <button type="submit" class="btn btn-outline">Cari</button>
        @if(request()->filled('q'))
        <a href="{{ route('admin.products.index') }}" class="btn btn-outline">Reset</a>
        @endif
    </form>

    <table>
        <thead>
            <tr>
                <th>Foto</th>
                <th>SKU</th>
                <th>Nama</th>
                <th>Kategori</th>
                <th>Harga</th>
                <th>Stok</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($products as $product)
            <tr>
                <td>
                    @if($product->image)
                    <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" style="width:52px; height:52px; object-fit:cover; border-radius:6px;">
                    @else
                    -
                    @endif
                </td>
                <td>{{ $product->sku }}</td>
                <td>{{ $product->name }}</td>
                <td>{{ $product->category?->name ?? '-' }}</td>
                <td>Rp {{ number_format((float) $product->price, 0, ',', '.') }}</td>
                <td>{{ $product->stock }}</td>
                <td>{{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                <td>
                    <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-outline">Edit</a>
                    <form action="{{ route('admin.products.destroy', $product) }}" method="POST" style="display:inline;" onsubmit="return confirm('Hapus atau nonaktifkan produk ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Hapus</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8">Belum ada data produk.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top:16px;">
        {{ $products->links() }}
    </div>
</div>
@endsection
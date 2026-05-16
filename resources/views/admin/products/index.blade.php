@extends('admin.layouts.admin')

@section('title', 'Products')
@section('heading', 'Products')

@section('content')

<div class="flex items-center justify-between mb-6">
    <p class="text-coffee-muted text-sm">{{ $products->total() }} products total</p>
    <a href="{{ route('admin.products.create') }}"
       class="bg-coffee-primary text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-coffee-accent transition-colors">
        + Add Product
    </a>
</div>

@if(session('success'))
    <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('success') }}</div>
@endif

<div class="bg-white rounded-xl shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-coffee-surface">
            <tr class="text-coffee-text">
                <th class="px-5 py-3 text-left font-semibold">Name</th>
                <th class="px-5 py-3 text-left font-semibold">Category</th>
                <th class="px-5 py-3 text-left font-semibold">Price</th>
                <th class="px-5 py-3 text-left font-semibold">Stock</th>
                <th class="px-5 py-3 text-left font-semibold">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-coffee-surface">
            @php
                $catColors = ['hot' => 'bg-amber-100 text-amber-700', 'cold' => 'bg-blue-100 text-blue-700', 'special' => 'bg-purple-100 text-purple-700'];
                $catLabels = ['hot' => 'Hot ☕', 'cold' => 'Cold 🧊', 'special' => 'Special ✨'];
            @endphp
            @forelse($products as $product)
            <tr class="{{ $product->quantity < 5 ? 'border-l-4 border-amber-400' : '' }}">
                <td class="px-5 py-3">
                    <div class="font-medium text-coffee-text">{{ $product->name }}</div>
                    <div class="text-coffee-muted text-xs mt-0.5 truncate max-w-xs">{{ $product->desc }}</div>
                </td>
                <td class="px-5 py-3">
                    <span class="text-xs font-medium px-2 py-0.5 rounded-full {{ $catColors[$product->category] ?? 'bg-gray-100 text-gray-600' }}">
                        {{ $catLabels[$product->category] ?? $product->category }}
                    </span>
                </td>
                <td class="px-5 py-3 text-coffee-primary font-semibold">RM {{ number_format($product->price, 2) }}</td>
                <td class="px-5 py-3">
                    <form method="POST" action="{{ route('admin.products.updateQuantity', $product->id) }}" class="flex items-center gap-2">
                        @csrf @method('PUT')
                        <input type="number" name="quantity" value="{{ $product->quantity }}" min="0"
                               class="w-20 border border-coffee-muted rounded-lg px-2 py-1 text-sm text-coffee-text text-center focus:outline-none focus:border-coffee-primary">
                        <button type="submit"
                                class="text-xs bg-coffee-surface text-coffee-text px-2 py-1 rounded hover:bg-coffee-muted transition-colors">
                            Set
                        </button>
                        @if($product->quantity < 5)
                            <span class="text-xs text-amber-600 font-medium">Low</span>
                        @endif
                    </form>
                </td>
                <td class="px-5 py-3">
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route('admin.products.toggleSpecial', $product->id) }}" class="inline">
                            @csrf
                            <button type="submit"
                                    title="{{ $product->is_special ? 'Remove Special' : 'Mark as Today\'s Special' }}"
                                    class="text-xs mr-2 {{ $product->is_special ? 'text-yellow-500 font-bold' : 'text-coffee-muted hover:text-yellow-500' }} transition-colors">
                                ⭐
                            </button>
                        </form>
                        <a href="{{ route('admin.products.edit', $product->id) }}"
                           class="text-blue-600 hover:text-blue-800 text-xs font-medium">Edit</a>
                        <form method="POST" action="{{ route('admin.products.destroy', $product->id) }}"
                              onsubmit="return confirm('Delete {{ addslashes($product->name) }}?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-600 hover:text-red-800 text-xs font-medium">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="px-5 py-10 text-center text-coffee-muted">No products yet.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($products->hasPages())
    <div class="mt-4 pagination">
        {{ $products->links() }}
    </div>
@endif

@endsection

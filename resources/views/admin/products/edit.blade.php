@extends('admin.layouts.admin')

@section('title', 'Edit Product')
@section('heading', 'Edit Product')

@section('content')
<div class="max-w-xl">
    <div class="bg-white rounded-xl shadow-sm p-6">
        @if($errors->any())
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded text-sm">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.products.update', $product->id) }}" enctype="multipart/form-data" class="space-y-4">
            @csrf @method('PUT')

            <div>
                <label class="block text-sm font-semibold text-coffee-text mb-1">Name</label>
                <input type="text" name="name" value="{{ old('name', $product->name) }}" required
                       class="w-full border border-coffee-muted rounded-lg px-3 py-2 text-coffee-text bg-coffee-bg focus:outline-none focus:border-coffee-primary">
            </div>

            <div>
                <label class="block text-sm font-semibold text-coffee-text mb-1">Description</label>
                <textarea name="desc" rows="3"
                          class="w-full border border-coffee-muted rounded-lg px-3 py-2 text-coffee-text bg-coffee-bg focus:outline-none focus:border-coffee-primary">{{ old('desc', $product->desc) }}</textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-coffee-text mb-1">Price (RM)</label>
                    <input type="number" name="price" value="{{ old('price', $product->price) }}" step="0.01" min="0" required
                           class="w-full border border-coffee-muted rounded-lg px-3 py-2 text-coffee-text bg-coffee-bg focus:outline-none focus:border-coffee-primary">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-coffee-text mb-1">Stock</label>
                    <input type="number" name="quantity" value="{{ old('quantity', $product->quantity) }}" min="0" required
                           class="w-full border border-coffee-muted rounded-lg px-3 py-2 text-coffee-text bg-coffee-bg focus:outline-none focus:border-coffee-primary">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-coffee-text mb-1">Category</label>
                <select name="category"
                        class="w-full border border-coffee-muted rounded-lg px-3 py-2 text-coffee-text bg-coffee-bg focus:outline-none focus:border-coffee-primary">
                    <option value="hot"     {{ old('category', $product->category) === 'hot'     ? 'selected' : '' }}>Hot ☕</option>
                    <option value="cold"    {{ old('category', $product->category) === 'cold'    ? 'selected' : '' }}>Cold 🧊</option>
                    <option value="special" {{ old('category', $product->category) === 'special' ? 'selected' : '' }}>Special ✨</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-semibold text-coffee-text mb-1">Product Image</label>
                @if($product->img)
                    <div class="mb-2">
                        <img src="{{ $product->imgUrl() }}" alt="{{ $product->name }}"
                             class="h-24 w-24 object-cover rounded-lg border border-coffee-muted">
                        <p class="text-xs text-coffee-muted mt-1">{{ $product->img }}</p>
                    </div>
                @endif
                <input type="file" name="img" accept="image/jpeg,image/png"
                       class="w-full text-sm text-coffee-muted file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-coffee-surface file:text-coffee-text hover:file:bg-coffee-muted">
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit"
                        class="bg-coffee-primary text-white px-5 py-2 rounded-lg font-semibold hover:bg-coffee-accent transition-colors">
                    Save Changes
                </button>
                <a href="{{ route('admin.products.index') }}"
                   class="border border-coffee-muted text-coffee-text px-5 py-2 rounded-lg font-semibold hover:bg-coffee-surface transition-colors">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection

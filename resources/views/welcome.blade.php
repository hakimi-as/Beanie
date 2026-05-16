@extends('layouts.customer')

@section('title', 'Welcome')

@section('content')

{{-- Hero Section --}}
<section class="relative min-h-screen flex items-center justify-center text-center overflow-hidden"
         style="background: linear-gradient(135deg, #3D1F0A 0%, #7B3F00 50%, #A0522D 100%);">
    <div class="relative z-10 px-4 py-20">
        <div class="text-8xl mb-6">☕</div>
        @if(isset($special) && $special)
        <div class="inline-flex items-center gap-2 bg-white/20 backdrop-blur-sm border border-white/30 rounded-full px-5 py-2 mb-4">
            <span class="text-yellow-300 text-lg">⭐</span>
            <span class="text-white text-sm font-semibold">Today's Special: {{ $special->name }} — RM {{ number_format($special->price, 2) }}</span>
        </div>
        @endif
        <h1 class="text-5xl md:text-7xl font-bold font-serif text-white mb-4 leading-tight">
            Crafted With Love
        </h1>
        <p class="text-xl text-coffee-surface mb-10 max-w-lg mx-auto opacity-90">
            Fresh brews, warm moments, delivered to you.
        </p>
        <a href="{{ route('menus') }}"
           class="inline-block bg-coffee-surface text-coffee-text font-semibold px-8 py-4 rounded-full text-lg hover:bg-white transition-colors shadow-lg">
            Browse Our Menu →
        </a>
    </div>
</section>

{{-- Feature Strip --}}
<section class="bg-coffee-surface py-12">
    <div class="max-w-4xl mx-auto px-4 grid grid-cols-1 md:grid-cols-3 gap-8 text-center">
        <div class="p-6">
            <div class="text-4xl mb-3">🌿</div>
            <h3 class="font-bold text-coffee-text text-lg mb-1">Fresh Beans</h3>
            <p class="text-coffee-muted text-sm">Sourced from the finest plantations, roasted daily.</p>
        </div>
        <div class="p-6">
            <div class="text-4xl mb-3">⚡</div>
            <h3 class="font-bold text-coffee-text text-lg mb-1">Quick Order</h3>
            <p class="text-coffee-muted text-sm">Browse, add to cart, and checkout in under a minute.</p>
        </div>
        <div class="p-6">
            <div class="text-4xl mb-3">❤️</div>
            <h3 class="font-bold text-coffee-text text-lg mb-1">Made With Care</h3>
            <p class="text-coffee-muted text-sm">Every cup crafted with passion and precision.</p>
        </div>
    </div>
</section>

{{-- Featured Drinks --}}
@if($featured->isNotEmpty())
<section class="py-16 bg-coffee-bg">
    <div class="max-w-6xl mx-auto px-4">
        <h2 class="text-3xl font-bold font-serif text-coffee-text text-center mb-2">Our Favourites</h2>
        <p class="text-coffee-muted text-center mb-10">Staff picks, always in season.</p>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            @foreach($featured as $product)
            <div class="bg-white rounded-2xl shadow-md overflow-hidden hover:shadow-xl transition-shadow">
                <div class="h-40 flex items-center justify-center text-6xl"
                     style="background: linear-gradient(135deg, #FAF0DC, #D2A679);">
                    ☕
                </div>
                <div class="p-5">
                    <h3 class="font-bold text-coffee-text text-lg mb-1">{{ $product->name }}</h3>
                    <p class="text-coffee-muted text-sm mb-3 line-clamp-2">{{ $product->desc }}</p>
                    <div class="flex items-center justify-between">
                        <span class="text-coffee-primary font-bold text-lg">RM {{ number_format($product->price, 2) }}</span>
                        <a href="{{ route('menus') }}"
                           class="bg-coffee-primary text-white px-4 py-1.5 rounded-full text-sm hover:bg-coffee-accent transition-colors">
                            Order Now
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <div class="text-center mt-10">
            <a href="{{ route('menus') }}"
               class="inline-block border-2 border-coffee-primary text-coffee-primary px-8 py-3 rounded-full font-semibold hover:bg-coffee-primary hover:text-white transition-colors">
                View Full Menu →
            </a>
        </div>
    </div>
</section>
@endif

@endsection

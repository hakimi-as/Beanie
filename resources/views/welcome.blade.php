@extends('layouts.customer')

@section('title', 'Welcome')

@section('content')

{{-- Hero Section --}}
<section class="relative min-h-screen flex items-center justify-center text-center overflow-hidden">

    {{-- Background image with dark overlay --}}
    <div class="absolute inset-0 bg-cover bg-center bg-no-repeat"
         style="background-image: url('https://images.unsplash.com/photo-1501339847302-ac426a4a7cbb?w=1920&h=1080&fit=crop&auto=format&q=80');">
    </div>
    <div class="absolute inset-0" style="background: linear-gradient(135deg, rgba(44,26,14,0.80) 0%, rgba(123,63,0,0.70) 50%, rgba(44,26,14,0.85) 100%);"></div>

    <div class="relative z-10 px-4 py-24 max-w-3xl mx-auto">

        @if(isset($special) && $special)
        <div class="inline-flex items-center gap-2 bg-white/15 backdrop-blur-sm border border-white/25 rounded-full px-5 py-2 mb-6">
            <span class="text-yellow-300 text-base">⭐</span>
            <span class="text-white text-sm font-medium">Today's Special: {{ $special->name }} — RM {{ number_format($special->price, 2) }}</span>
        </div>
        @endif

        <h1 class="text-5xl md:text-7xl font-bold font-serif text-white mb-5 leading-tight">
            Crafted<br>With Love
        </h1>
        <p class="text-xl text-white/80 mb-10 max-w-lg mx-auto leading-relaxed">
            Fresh brews, warm moments, and every cup made just for you.
        </p>
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="{{ route('menus') }}"
               class="inline-block bg-white text-coffee-text font-semibold px-8 py-4 rounded-full text-base hover:bg-coffee-surface transition-colors shadow-lg">
                Browse Our Menu
            </a>
            <a href="{{ route('contact.form') }}"
               class="inline-block bg-transparent text-white font-semibold px-8 py-4 rounded-full text-base border-2 border-white/50 hover:border-white hover:bg-white/10 transition-colors">
                Find Us
            </a>
        </div>
    </div>

    {{-- Scroll hint --}}
    <div class="absolute bottom-8 left-1/2 -translate-x-1/2 text-white/50 animate-bounce">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
    </div>
</section>

{{-- Feature Strip --}}
<section class="bg-coffee-surface py-14">
    <div class="max-w-5xl mx-auto px-4 grid grid-cols-1 md:grid-cols-3 gap-8 text-center">
        <div class="p-6">
            <div class="w-14 h-14 bg-coffee-bg rounded-2xl flex items-center justify-center text-3xl mx-auto mb-4 shadow-sm">🌿</div>
            <h3 class="font-bold text-coffee-text text-lg mb-2">Fresh Beans Daily</h3>
            <p class="text-coffee-muted text-sm leading-relaxed">Sourced from the finest Malaysian and regional plantations, roasted fresh every morning.</p>
        </div>
        <div class="p-6">
            <div class="w-14 h-14 bg-coffee-bg rounded-2xl flex items-center justify-center text-3xl mx-auto mb-4 shadow-sm">⚡</div>
            <h3 class="font-bold text-coffee-text text-lg mb-2">Order in Seconds</h3>
            <p class="text-coffee-muted text-sm leading-relaxed">Browse our menu, add to cart, and checkout in under a minute. No fuss, just good coffee.</p>
        </div>
        <div class="p-6">
            <div class="w-14 h-14 bg-coffee-bg rounded-2xl flex items-center justify-center text-3xl mx-auto mb-4 shadow-sm">❤️</div>
            <h3 class="font-bold text-coffee-text text-lg mb-2">Made With Care</h3>
            <p class="text-coffee-muted text-sm leading-relaxed">Every cup is crafted by our trained baristas with passion, precision, and a lot of love.</p>
        </div>
    </div>
</section>

{{-- Today's Special (large card) --}}
@if(isset($special) && $special)
<section class="py-16 bg-coffee-bg">
    <div class="max-w-4xl mx-auto px-4">
        <h2 class="text-3xl font-bold font-serif text-coffee-text text-center mb-10">Today's Special</h2>
        <div class="bg-white rounded-3xl shadow-xl overflow-hidden flex flex-col md:flex-row">
            <div class="md:w-1/2 h-64 md:h-auto relative overflow-hidden bg-gradient-to-br from-amber-100 to-amber-300">
                @if($special->imgUrl())
                <img src="{{ $special->imgUrl() }}"
                     alt="{{ $special->name }}"
                     class="w-full h-full object-cover"
                     onerror="this.style.display='none'">
                @endif
            </div>
            <div class="md:w-1/2 p-10 flex flex-col justify-center">
                <span class="inline-flex items-center gap-1.5 text-amber-600 text-sm font-semibold mb-3">
                    <span>⭐</span> Staff Pick
                </span>
                <h3 class="text-3xl font-bold font-serif text-coffee-text mb-3">{{ $special->name }}</h3>
                <p class="text-coffee-muted mb-6 leading-relaxed">{{ $special->desc }}</p>
                <div class="flex items-center justify-between">
                    <span class="text-3xl font-bold text-coffee-primary">RM {{ number_format($special->price, 2) }}</span>
                    <a href="{{ route('menus') }}"
                       class="bg-coffee-primary text-white px-6 py-3 rounded-full font-semibold hover:bg-coffee-accent transition-colors">
                        Order Now
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endif

{{-- Featured Drinks --}}
@if($featured->isNotEmpty())
<section class="py-16 {{ isset($special) && $special ? 'bg-coffee-surface' : 'bg-coffee-bg' }}">
    <div class="max-w-6xl mx-auto px-4">
        <h2 class="text-3xl font-bold font-serif text-coffee-text text-center mb-2">Our Favourites</h2>
        <p class="text-coffee-muted text-center mb-10">Staff picks that are always in season.</p>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            @foreach($featured as $product)
            <div class="bg-white rounded-2xl shadow-md overflow-hidden hover:shadow-xl hover:-translate-y-1 transition-all duration-200">
                <div class="h-52 overflow-hidden relative bg-gradient-to-br from-amber-100 to-amber-300">
                    @if($product->imgUrl())
                    <img src="{{ $product->imgUrl() }}"
                         alt="{{ $product->name }}"
                         class="w-full h-full object-cover"
                         onerror="this.style.display='none'">
                    @endif
                </div>
                <div class="p-5">
                    <h3 class="font-bold text-coffee-text text-lg mb-1">{{ $product->name }}</h3>
                    <p class="text-coffee-muted text-sm mb-4 line-clamp-2 leading-relaxed">{{ $product->desc }}</p>
                    <div class="flex items-center justify-between">
                        <span class="text-coffee-primary font-bold text-xl">RM {{ number_format($product->price, 2) }}</span>
                        <a href="{{ route('menus') }}"
                           class="bg-coffee-primary text-white px-5 py-2 rounded-full text-sm font-medium hover:bg-coffee-accent transition-colors">
                            Order
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <div class="text-center mt-12">
            <a href="{{ route('menus') }}"
               class="inline-block border-2 border-coffee-primary text-coffee-primary px-8 py-3 rounded-full font-semibold hover:bg-coffee-primary hover:text-white transition-colors">
                View Full Menu →
            </a>
        </div>
    </div>
</section>
@endif

{{-- About Strip --}}
<section class="relative py-20 overflow-hidden">
    <div class="absolute inset-0 bg-cover bg-center bg-no-repeat"
         style="background-image: url('https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?w=1920&h=600&fit=crop&auto=format&q=80');">
    </div>
    <div class="absolute inset-0" style="background: rgba(44,26,14,0.78);"></div>
    <div class="relative z-10 max-w-2xl mx-auto px-4 text-center">
        <p class="text-coffee-muted text-sm uppercase tracking-widest mb-4 font-medium">Our Story</p>
        <h2 class="text-4xl font-bold font-serif text-white mb-6 leading-snug">
            Born from a love of good coffee
        </h2>
        <p class="text-white/75 text-lg leading-relaxed mb-8">
            Beanie started as a small corner in Bangsar with a simple mission — to serve coffee that makes you pause and savour the moment. Every bean is chosen with intention, every cup poured with care.
        </p>
        <a href="{{ route('contact.form') }}"
           class="inline-block bg-white text-coffee-text font-semibold px-7 py-3 rounded-full hover:bg-coffee-surface transition-colors">
            Come Visit Us
        </a>
    </div>
</section>

@endsection

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Beanie') — Beanie Coffee</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-coffee-bg text-coffee-text font-sans min-h-screen flex flex-col">

    {{-- Sticky Navbar --}}
    <nav class="sticky top-0 z-50 bg-coffee-text shadow-lg">
        <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between">
            <a href="{{ route('welcome') }}" class="text-coffee-surface text-xl font-bold font-serif tracking-wide">
                ☕ Beanie.
            </a>
            <div class="flex items-center gap-5 text-sm">
                <a href="{{ route('menus') }}" class="text-coffee-muted hover:text-coffee-surface transition-colors">Menu</a>
                <a href="{{ route('contact.form') }}" class="text-coffee-muted hover:text-coffee-surface transition-colors">Contact</a>
                @auth
                    <a href="{{ route('profile') }}" class="text-coffee-muted hover:text-coffee-surface transition-colors">Profile</a>
                    <a href="{{ route('order.status') }}" class="text-coffee-muted hover:text-coffee-surface transition-colors">My Orders</a>
                    <a href="{{ route('checkout') }}"
                       id="cart-nav-btn"
                       class="bg-coffee-primary text-white px-3 py-1 rounded-full text-sm hidden hover:bg-coffee-accent transition-colors">
                        🛒 Cart (<span id="cart-nav-count">0</span>)
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="text-coffee-muted hover:text-coffee-surface transition-colors">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="bg-coffee-primary text-white px-4 py-1.5 rounded-full hover:bg-coffee-accent transition-colors">Login</a>
                @endauth
            </div>
        </div>
    </nav>

    {{-- Flash messages --}}
    @if (session('error'))
        <div class="max-w-6xl mx-auto w-full px-4 mt-4">
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">{{ session('error') }}</div>
        </div>
    @endif
    @if (session('message'))
        <div class="max-w-6xl mx-auto w-full px-4 mt-4">
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('message') }}</div>
        </div>
    @endif
    @if ($errors->has('stock'))
        <div class="max-w-6xl mx-auto w-full px-4 mt-4">
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">{{ $errors->first('stock') }}</div>
        </div>
    @endif

    {{-- Page content --}}
    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="bg-coffee-text text-coffee-muted mt-16 py-10">
        <div class="max-w-6xl mx-auto px-4 text-center">
            <p class="text-coffee-surface font-serif text-lg mb-1">☕ Beanie.</p>
            <p class="text-sm mb-4 italic">"Crafted with love, one cup at a time."</p>
            <div class="flex justify-center gap-6 text-sm mb-4">
                <a href="{{ route('menus') }}" class="hover:text-coffee-surface transition-colors">Menu</a>
                <a href="{{ route('contact.form') }}" class="hover:text-coffee-surface transition-colors">Contact</a>
                @auth
                    <a href="{{ route('order.status') }}" class="hover:text-coffee-surface transition-colors">My Orders</a>
                @endauth
            </div>
            <p class="text-xs">© {{ date('Y') }} Beanie. All rights reserved.</p>
        </div>
    </footer>

    {{-- Cart badge updater (runs on every page) --}}
    <script>
        (function () {
            try {
                const cart = JSON.parse(localStorage.getItem('beanie_cart') || '{}');
                const count = Object.values(cart).reduce(function(s, q) { return s + q; }, 0);
                const btn = document.getElementById('cart-nav-btn');
                const countEl = document.getElementById('cart-nav-count');
                if (btn && count > 0) {
                    if (countEl) countEl.textContent = count;
                    btn.classList.remove('hidden');
                }
            } catch(e) {}
        })();
    </script>

    @stack('scripts')
</body>
</html>

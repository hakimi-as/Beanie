@extends('layouts.customer')

@section('title', 'Menu')

@section('content')

<div class="max-w-6xl mx-auto px-4 py-10 pb-32">

    <h1 class="text-4xl font-bold font-serif text-coffee-text mb-2">Our Menu</h1>
    <p class="text-coffee-muted mb-8">Fresh brews made to order. Add your favourites to the cart.</p>

    {{-- Search --}}
    <div class="mb-5">
        <input type="text" id="menu-search" placeholder="Search drinks..."
               class="w-full md:w-72 border border-coffee-muted rounded-full px-5 py-2.5 text-sm text-coffee-text bg-white focus:outline-none focus:border-coffee-primary transition-colors">
    </div>

    {{-- Category filter pills --}}
    <div class="flex gap-3 mb-8 flex-wrap" id="category-filters">
        <button data-filter="all"
                class="filter-pill px-5 py-2 rounded-full font-medium text-sm bg-coffee-primary text-white border-2 border-coffee-primary transition-all">
            All
        </button>
        <button data-filter="hot"
                class="filter-pill px-5 py-2 rounded-full font-medium text-sm bg-transparent text-coffee-text border-2 border-coffee-muted hover:border-coffee-primary transition-all">
            Hot ☕
        </button>
        <button data-filter="cold"
                class="filter-pill px-5 py-2 rounded-full font-medium text-sm bg-transparent text-coffee-text border-2 border-coffee-muted hover:border-coffee-primary transition-all">
            Cold 🧊
        </button>
        <button data-filter="special"
                class="filter-pill px-5 py-2 rounded-full font-medium text-sm bg-transparent text-coffee-text border-2 border-coffee-muted hover:border-coffee-primary transition-all">
            Special ✨
        </button>
    </div>

    {{-- Product Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6" id="product-grid">
        @foreach($menuItems as $product)
        <div class="product-card bg-white rounded-2xl shadow-md overflow-hidden transition-all hover:shadow-lg border-2 border-transparent"
             data-id="{{ $product->id }}"
             data-price="{{ $product->price }}"
             data-name="{{ $product->name }}"
             data-stock="{{ $product->quantity }}"
             data-category="{{ $product->category }}"
             id="card-{{ $product->id }}">

            {{-- Image area --}}
            <div class="h-48 overflow-hidden relative bg-gradient-to-br from-amber-100 to-amber-300">
                @if($product->imgUrl())
                <img src="{{ $product->imgUrl() }}"
                     alt="{{ $product->name }}"
                     class="w-full h-full object-cover transition-transform duration-300 hover:scale-105"
                     onerror="this.style.display='none'">
                @endif
            </div>

            <div class="p-4">
                <div class="flex items-start justify-between mb-1">
                    <h3 class="font-bold text-coffee-text text-lg">{{ $product->name }}</h3>
                    @if($product->quantity > 0 && $product->quantity < 5)
                        <span class="text-xs bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full ml-2 whitespace-nowrap">
                            Only {{ $product->quantity }} left
                        </span>
                    @endif
                </div>
                <p class="text-coffee-muted text-sm mb-3 line-clamp-2">{{ $product->desc }}</p>
                <div class="flex items-center justify-between">
                    <span class="text-coffee-primary font-bold text-lg">RM {{ number_format($product->price, 2) }}</span>

                    @if($product->quantity <= 0)
                        <button disabled
                                class="bg-gray-200 text-gray-400 px-4 py-1.5 rounded-full text-sm cursor-not-allowed">
                            Sold Out
                        </button>
                    @else
                        {{-- Add button (shown when not in cart) --}}
                        <button onclick="addToCart({{ $product->id }})"
                                id="add-btn-{{ $product->id }}"
                                class="bg-coffee-primary text-white px-4 py-1.5 rounded-full text-sm hover:bg-coffee-accent transition-colors">
                            + Add
                        </button>
                        {{-- Qty controls (shown when in cart) --}}
                        <div id="qty-ctrl-{{ $product->id }}" class="hidden flex items-center gap-2">
                            <button onclick="changeQty({{ $product->id }}, -1)"
                                    class="w-7 h-7 bg-coffee-surface text-coffee-text rounded-full font-bold text-lg flex items-center justify-center hover:bg-coffee-muted transition-colors">−</button>
                            <span id="qty-display-{{ $product->id }}" class="font-bold text-coffee-text min-w-[1.5rem] text-center">1</span>
                            <button onclick="changeQty({{ $product->id }}, 1)"
                                    class="w-7 h-7 bg-coffee-surface text-coffee-text rounded-full font-bold text-lg flex items-center justify-center hover:bg-coffee-muted transition-colors">+</button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>

{{-- Sticky Checkout Bar --}}
<div id="checkout-bar"
     class="fixed bottom-0 left-0 right-0 bg-coffee-text text-white px-6 py-4 hidden z-40 shadow-2xl">
    <div class="max-w-6xl mx-auto flex items-center justify-between">
        <div class="flex items-center gap-3">
            <span class="text-2xl">🛒</span>
            <div>
                <span class="font-bold" id="bar-count">0</span>
                <span class="text-coffee-muted text-sm"> items</span>
                <span class="text-coffee-muted mx-2">·</span>
                <span class="font-bold text-coffee-surface" id="bar-total">RM 0.00</span>
            </div>
        </div>
        <a href="/checkout"
           class="bg-coffee-primary text-white px-6 py-2.5 rounded-full font-semibold hover:bg-coffee-accent transition-colors">
            Checkout →
        </a>
    </div>
</div>

@endsection

@push('scripts')
<script>
(function () {
    // Product prices map built from PHP data
    const prices = {
        @foreach($menuItems as $p)
        {{ $p->id }}: {{ (float)$p->price }},
        @endforeach
    };

    function getCart() {
        try { return JSON.parse(localStorage.getItem('beanie_cart') || '{}'); }
        catch (e) { return {}; }
    }

    function saveCart(cart) {
        localStorage.setItem('beanie_cart', JSON.stringify(cart));
        updateBar(cart);
        updateNavBadge(cart);
    }

    function updateBar(cart) {
        const entries = Object.entries(cart);
        const count = entries.reduce(function(s, kv) { return s + kv[1]; }, 0);
        const total = entries.reduce(function(s, kv) { return s + (prices[kv[0]] || 0) * kv[1]; }, 0);
        const bar = document.getElementById('checkout-bar');
        const barCount = document.getElementById('bar-count');
        const barTotal = document.getElementById('bar-total');
        if (bar) {
            if (count > 0) {
                bar.classList.remove('hidden');
                if (barCount) barCount.textContent = count;
                if (barTotal) barTotal.textContent = 'RM ' + total.toFixed(2);
            } else {
                bar.classList.add('hidden');
            }
        }
    }

    function updateNavBadge(cart) {
        const count = Object.values(cart).reduce(function(s, q) { return s + q; }, 0);
        const btn = document.getElementById('cart-nav-btn');
        const countEl = document.getElementById('cart-nav-count');
        if (btn) {
            if (count > 0) {
                if (countEl) countEl.textContent = count;
                btn.classList.remove('hidden');
            } else {
                btn.classList.add('hidden');
            }
        }
    }

    function updateCardUI(id, qty) {
        const addBtn = document.getElementById('add-btn-' + id);
        const qtyCtrl = document.getElementById('qty-ctrl-' + id);
        const qtyDisplay = document.getElementById('qty-display-' + id);
        const card = document.getElementById('card-' + id);
        if (qty > 0) {
            if (addBtn) addBtn.classList.add('hidden');
            if (qtyCtrl) qtyCtrl.classList.remove('hidden');
            if (qtyDisplay) qtyDisplay.textContent = qty;
            if (card) card.classList.add('border-coffee-primary');
        } else {
            if (addBtn) addBtn.classList.remove('hidden');
            if (qtyCtrl) qtyCtrl.classList.add('hidden');
            if (card) card.classList.remove('border-coffee-primary');
        }
    }

    window.addToCart = function(id) {
        const cart = getCart();
        cart[id] = (cart[id] || 0) + 1;
        saveCart(cart);
        updateCardUI(id, cart[id]);
    };

    window.changeQty = function(id, delta) {
        const cart = getCart();
        const newQty = (cart[id] || 0) + delta;
        if (newQty <= 0) {
            delete cart[id];
        } else {
            cart[id] = newQty;
        }
        saveCart(cart);
        updateCardUI(id, cart[id] || 0);
    };

    // Restore cart state on page load
    const cart = getCart();
    Object.entries(cart).forEach(function(kv) {
        updateCardUI(parseInt(kv[0]), kv[1]);
    });
    updateBar(cart);
    updateNavBadge(cart);

    // Combined filter: category pill + search query
    function applyFilters() {
        var query = (document.getElementById('menu-search') ? document.getElementById('menu-search').value : '').toLowerCase().trim();
        var activePill = document.querySelector('.filter-pill.bg-coffee-primary');
        var activeFilter = activePill ? activePill.dataset.filter : 'all';
        document.querySelectorAll('.product-card').forEach(function(card) {
            var nameMatch = !query || (card.dataset.name || '').toLowerCase().includes(query);
            var catMatch = activeFilter === 'all' || card.dataset.category === activeFilter;
            card.style.display = (nameMatch && catMatch) ? '' : 'none';
        });
    }

    // Category pills
    document.querySelectorAll('.filter-pill').forEach(function(pill) {
        pill.addEventListener('click', function() {
            document.querySelectorAll('.filter-pill').forEach(function(p) {
                p.classList.remove('bg-coffee-primary', 'text-white', 'border-coffee-primary');
                p.classList.add('bg-transparent', 'text-coffee-text', 'border-coffee-muted');
            });
            this.classList.remove('bg-transparent', 'text-coffee-text', 'border-coffee-muted');
            this.classList.add('bg-coffee-primary', 'text-white', 'border-coffee-primary');
            applyFilters();
        });
    });

    // Search
    var searchInput = document.getElementById('menu-search');
    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }

})();
</script>
@endpush

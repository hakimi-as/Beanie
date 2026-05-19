# Beanie Phase 2 — Customer Experience Redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace all customer-facing pages with the Warm & Artisan visual design — new shared layout, landing page, menu grid with localStorage cart, checkout flow, order status, and restyled auth pages.

**Architecture:** Vite-compiled Tailwind with coffee colour tokens defined in `tailwind.config.js`. All customer pages extend a shared `layouts/customer.blade.php`. Cart state lives in `localStorage` under key `beanie_cart` as `{productId: quantity}` JSON. No new packages. Backend controllers are minimally touched — this phase is primarily view work.

**Tech Stack:** Laravel 12, Blade, Tailwind CSS (Vite), Vanilla JS (inline in views), Pest.

---

## Design Tokens (reference for all tasks)

| Token | Tailwind class | Hex |
|-------|---------------|-----|
| Primary | `bg-coffee-primary` / `text-coffee-primary` | `#7B3F00` |
| Surface | `bg-coffee-surface` | `#FAF0DC` |
| Background | `bg-coffee-bg` | `#FFF8EF` |
| Text | `text-coffee-text` | `#2C1A0E` |
| Accent | `bg-coffee-accent` / `text-coffee-accent` | `#A0522D` |
| Muted | `text-coffee-muted` | `#D2A679` |

---

## File Map

| Action | File | Purpose |
|--------|------|---------|
| Modify | `tailwind.config.js` | Add `coffee.*` colour tokens + serif font |
| Create | `resources/views/layouts/customer.blade.php` | Shared navbar + footer for all customer pages |
| Create/Replace | `resources/views/welcome.blade.php` | Landing page: hero, feature strip, featured drinks |
| Create/Replace | `resources/views/menus.blade.php` | Menu grid with localStorage cart |
| Create | `app/Http/Controllers/CheckoutController.php` | GET /checkout — serves checkout view |
| Create | `resources/views/checkout/index.blade.php` | Checkout: cart review + payment form |
| Modify | `routes/web.php` | Add GET /checkout route + pass featured products to welcome |
| Create | `resources/views/orders/status.blade.php` | Per-order cards with status badges |
| Modify | `resources/views/orders/success.blade.php` | Update to extend customer layout |
| Modify | `resources/views/auth/login.blade.php` | Restyle to coffee palette |
| Create/Modify | `resources/views/auth/register.blade.php` | Restyle to coffee palette |
| Create | `tests/Feature/CustomerPagesTest.php` | HTTP smoke tests for all customer routes |

---

## Task 1: Tailwind Coffee Tokens + Shared Customer Layout

**Files:**
- Modify: `tailwind.config.js`
- Create: `resources/views/layouts/customer.blade.php`
- Create: `tests/Feature/CustomerPagesTest.php` (partial — just the first test)

---

- [ ] **Step 1: Write the first failing test**

Create `tests/Feature/CustomerPagesTest.php`:

```php
<?php

it('landing page loads successfully', function () {
    $this->get('/')->assertStatus(200);
});
```

Run it — expect failure only if the welcome view is broken (it may pass if view already exists):
```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="landing page loads"
```

- [ ] **Step 2: Update `tailwind.config.js`**

Replace the full file:

```js
import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],
    theme: {
        extend: {
            colors: {
                coffee: {
                    primary: '#7B3F00',
                    surface: '#FAF0DC',
                    bg:      '#FFF8EF',
                    text:    '#2C1A0E',
                    accent:  '#A0522D',
                    muted:   '#D2A679',
                },
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                serif: ['Georgia', 'ui-serif', 'serif'],
            },
        },
    },
    plugins: [forms],
};
```

- [ ] **Step 3: Rebuild Tailwind assets**

```
cd D:\Projects\WebAppProject\Beanie && npm run build
```

Expected: `public/build/` updated with new coffee colour utilities.

- [ ] **Step 4: Create the shared customer layout**

Create `resources/views/layouts/customer.blade.php`:

```html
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
                    <a href="{{ route('order.status') }}" class="text-coffee-muted hover:text-coffee-surface transition-colors">My Orders</a>
                    <a href="/checkout"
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
```

- [ ] **Step 5: Verify the layout compiles without errors**

Start the dev server momentarily to check no syntax errors in Blade:
```
cd D:\Projects\WebAppProject\Beanie && php artisan route:list --path=/ 2>&1
```

Expected: no errors.

- [ ] **Step 6: Run the test**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="landing page loads"
```

Expected: PASS (the test checks HTTP 200, which works if `welcome.blade.php` exists and doesn't crash).

- [ ] **Step 7: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add tailwind.config.js resources/views/layouts/customer.blade.php tests/Feature/CustomerPagesTest.php && git commit -m "feat: add coffee colour tokens and shared customer layout"
```

---

## Task 2: Landing Page

**Files:**
- Modify: `routes/web.php` — pass `$featured` products to welcome view
- Create/Replace: `resources/views/welcome.blade.php`
- Modify: `tests/Feature/CustomerPagesTest.php` — add landing page product test

---

- [ ] **Step 1: Add the landing page test**

Open `tests/Feature/CustomerPagesTest.php` and add:

```php
<?php

use App\Models\Product;

it('landing page loads successfully', function () {
    $this->get('/')->assertStatus(200);
});

it('landing page passes featured products to view', function () {
    Product::factory()->count(5)->create(['quantity' => 10]);

    $this->get('/')
        ->assertStatus(200)
        ->assertViewHas('featured');
});
```

Run — expect the second test to fail because the route doesn't pass `featured` yet:
```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=CustomerPagesTest
```

- [ ] **Step 2: Update the root route to pass featured products**

Open `routes/web.php`. Replace the root route line:

```php
Route::get('/', function () {
    $featured = \App\Models\Product::where('quantity', '>', 0)->take(3)->get();
    return view('welcome', compact('featured'))->with('message', session('message'));
})->name('welcome');
```

- [ ] **Step 3: Run the test — expect pass**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=CustomerPagesTest
```

Expected: both tests pass.

- [ ] **Step 4: Create the landing page view**

Create/replace `resources/views/welcome.blade.php`:

```html
@extends('layouts.customer')

@section('title', 'Welcome')

@section('content')

{{-- Hero Section --}}
<section class="relative min-h-screen flex items-center justify-center text-center overflow-hidden"
         style="background: linear-gradient(135deg, #3D1F0A 0%, #7B3F00 50%, #A0522D 100%);">
    <div class="relative z-10 px-4 py-20">
        <div class="text-8xl mb-6">☕</div>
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
```

- [ ] **Step 5: Run tests**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=CustomerPagesTest
```

Expected: both tests pass.

- [ ] **Step 6: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add routes/web.php resources/views/welcome.blade.php tests/Feature/CustomerPagesTest.php && git commit -m "feat: landing page with hero, feature strip, and featured drinks"
```

---

## Task 3: Menu Page

**Files:**
- Create/Replace: `resources/views/menus.blade.php`
- Modify: `tests/Feature/CustomerPagesTest.php` — add menu test

No controller changes needed — `MenuController@menus` already passes all products.

---

- [ ] **Step 1: Add the menu test**

Open `tests/Feature/CustomerPagesTest.php`. Add after existing tests:

```php
it('menu page loads and displays products', function () {
    Product::factory()->count(3)->create();

    $this->get('/menus')
        ->assertStatus(200)
        ->assertViewHas('menuItems');
});
```

Run — expect pass (MenuController already works):
```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=CustomerPagesTest
```

- [ ] **Step 2: Create the menu page view**

Create/replace `resources/views/menus.blade.php`:

```html
@extends('layouts.customer')

@section('title', 'Menu')

@section('content')

<div class="max-w-6xl mx-auto px-4 py-10 pb-32">

    <h1 class="text-4xl font-bold font-serif text-coffee-text mb-2">Our Menu</h1>
    <p class="text-coffee-muted mb-8">Fresh brews made to order. Add your favourites to the cart.</p>

    {{-- Category pills (All only for now — categories added in Phase 4) --}}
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
             data-category="all"
             id="card-{{ $product->id }}">

            {{-- Image area --}}
            <div class="h-36 flex items-center justify-center text-5xl"
                 style="background: linear-gradient(135deg, #FAF0DC, #D2A679);">
                ☕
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
    // Product prices map: { id: price }
    const prices = {
        @foreach($menuItems as $p)
        {{ $p->id }}: {{ $p->price }},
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
        const count = entries.reduce((s, [, q]) => s + q, 0);
        const total = entries.reduce((s, [id, q]) => s + (prices[id] || 0) * q, 0);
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
        const count = Object.values(cart).reduce((s, q) => s + q, 0);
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

    // Expose to onclick handlers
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
    Object.entries(cart).forEach(([id, qty]) => {
        updateCardUI(parseInt(id), qty);
    });
    updateBar(cart);
    updateNavBadge(cart);

    // Category filter pills
    document.querySelectorAll('.filter-pill').forEach(function(pill) {
        pill.addEventListener('click', function() {
            const filter = this.dataset.filter;
            // Update pill styles
            document.querySelectorAll('.filter-pill').forEach(function(p) {
                p.classList.remove('bg-coffee-primary', 'text-white', 'border-coffee-primary');
                p.classList.add('bg-transparent', 'text-coffee-text', 'border-coffee-muted');
            });
            this.classList.remove('bg-transparent', 'text-coffee-text', 'border-coffee-muted');
            this.classList.add('bg-coffee-primary', 'text-white', 'border-coffee-primary');
            // Filter cards
            document.querySelectorAll('.product-card').forEach(function(card) {
                const cat = card.dataset.category;
                if (filter === 'all' || cat === filter) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    });

})();
</script>
@endpush
```

- [ ] **Step 3: Run tests**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=CustomerPagesTest
```

Expected: all pass.

- [ ] **Step 4: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add resources/views/menus.blade.php tests/Feature/CustomerPagesTest.php && git commit -m "feat: menu page with card grid and localStorage cart"
```

---

## Task 4: Checkout Page

**Files:**
- Create: `app/Http/Controllers/CheckoutController.php`
- Create: `resources/views/checkout/index.blade.php`
- Modify: `routes/web.php` — add GET /checkout
- Modify: `tests/Feature/CustomerPagesTest.php` — add checkout tests

---

- [ ] **Step 1: Add checkout tests**

Open `tests/Feature/CustomerPagesTest.php`. Add:

```php
it('checkout redirects unauthenticated users to login', function () {
    $this->get('/checkout')->assertRedirect('/login');
});

it('checkout page loads for authenticated users', function () {
    $user = \App\Models\User::factory()->create();
    $this->actingAs($user)->get('/checkout')->assertStatus(200);
});
```

Run — expect both to fail (no checkout route yet):
```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=CustomerPagesTest
```

- [ ] **Step 2: Create CheckoutController**

Create `app/Http/Controllers/CheckoutController.php`:

```php
<?php

namespace App\Http\Controllers;

class CheckoutController extends Controller
{
    public function index()
    {
        return view('checkout.index', [
            'user' => auth()->user(),
        ]);
    }
}
```

- [ ] **Step 3: Add the checkout route**

Open `routes/web.php`. Add inside the `auth` middleware group (after `order.status` line):

```php
Route::get('/checkout', [\App\Http\Controllers\CheckoutController::class, 'index'])->name('checkout');
```

Also add the import at the top of the file with the other use statements:
```php
use App\Http\Controllers\CheckoutController;
```

And change the route to use the imported class:
```php
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
```

- [ ] **Step 4: Run tests — expect pass**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=CustomerPagesTest
```

Expected: all tests pass.

- [ ] **Step 5: Create the checkout view**

Create `resources/views/checkout/index.blade.php`:

```html
@extends('layouts.customer')

@section('title', 'Checkout')

@section('content')
<div class="max-w-2xl mx-auto px-4 py-10">

    {{-- Progress Bar --}}
    <div class="flex items-center justify-center mb-10 gap-0">
        <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-full bg-coffee-primary text-white flex items-center justify-center text-sm font-bold">1</div>
            <span class="text-coffee-text font-medium text-sm">Cart Review</span>
        </div>
        <div class="w-12 h-0.5 bg-coffee-muted mx-2"></div>
        <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-full bg-coffee-primary text-white flex items-center justify-center text-sm font-bold">2</div>
            <span class="text-coffee-text font-medium text-sm">Payment</span>
        </div>
        <div class="w-12 h-0.5 bg-coffee-muted mx-2"></div>
        <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-full bg-coffee-muted text-white flex items-center justify-center text-sm font-bold">3</div>
            <span class="text-coffee-muted font-medium text-sm">Done</span>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-md p-6">

        {{-- Cart Review --}}
        <h2 class="text-xl font-bold text-coffee-text mb-4">Your Order</h2>
        <div id="cart-items-list" class="space-y-3 mb-6">
            <p class="text-coffee-muted text-sm" id="empty-cart-msg">Your cart is empty.</p>
        </div>

        <div class="border-t border-coffee-surface pt-4 mb-6 flex justify-between items-center">
            <span class="font-semibold text-coffee-text">Subtotal</span>
            <span class="font-bold text-coffee-primary text-xl" id="subtotal-display">RM 0.00</span>
        </div>

        {{-- Order Form --}}
        <form method="POST" action="{{ route('order.store') }}" id="checkout-form">
            @csrf

            <h2 class="text-xl font-bold text-coffee-text mb-4">Your Details</h2>

            <div class="space-y-4 mb-6">
                <div>
                    <label class="block text-sm font-medium text-coffee-text mb-1">Name</label>
                    <input type="text" name="name" value="{{ $user->name }}" required
                           class="w-full border border-coffee-muted rounded-lg px-4 py-2 focus:outline-none focus:border-coffee-primary text-coffee-text bg-coffee-bg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-coffee-text mb-1">Email</label>
                    <input type="email" name="email" value="{{ $user->email }}" required
                           class="w-full border border-coffee-muted rounded-lg px-4 py-2 focus:outline-none focus:border-coffee-primary text-coffee-text bg-coffee-bg">
                </div>
            </div>

            <h2 class="text-xl font-bold text-coffee-text mb-4">Payment Method</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
                <label class="payment-option cursor-pointer">
                    <input type="radio" name="payment_method" value="cod" class="sr-only" checked>
                    <div class="payment-card border-2 border-coffee-primary bg-coffee-surface rounded-xl p-4 text-center transition-all">
                        <div class="text-2xl mb-1">💵</div>
                        <div class="font-semibold text-coffee-text text-sm">Cash on Delivery</div>
                    </div>
                </label>
                <label class="payment-option cursor-pointer">
                    <input type="radio" name="payment_method" value="online_transfer" class="sr-only">
                    <div class="payment-card border-2 border-coffee-muted rounded-xl p-4 text-center transition-all hover:border-coffee-primary">
                        <div class="text-2xl mb-1">📱</div>
                        <div class="font-semibold text-coffee-text text-sm">Online Transfer</div>
                    </div>
                </label>
                <label class="payment-option cursor-pointer">
                    <input type="radio" name="payment_method" value="credit_card" class="sr-only">
                    <div class="payment-card border-2 border-coffee-muted rounded-xl p-4 text-center transition-all hover:border-coffee-primary">
                        <div class="text-2xl mb-1">💳</div>
                        <div class="font-semibold text-coffee-text text-sm">Credit Card</div>
                    </div>
                </label>
            </div>

            {{-- Hidden cart field — populated by JS --}}
            <input type="hidden" name="cart" id="cart-hidden-input">

            <div class="flex gap-3">
                <a href="{{ route('menus') }}"
                   class="flex-1 text-center border-2 border-coffee-muted text-coffee-text py-3 rounded-full font-semibold hover:border-coffee-primary transition-colors">
                    ← Back to Menu
                </a>
                <button type="submit" id="place-order-btn"
                        class="flex-2 flex-1 bg-coffee-primary text-white py-3 rounded-full font-semibold hover:bg-coffee-accent transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                    Place Order →
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const prices = {};  // Will be populated by AJAX or page data — see note below
    const PRODUCTS_URL = '/menus';

    function getCart() {
        try { return JSON.parse(localStorage.getItem('beanie_cart') || '{}'); }
        catch (e) { return {}; }
    }

    // Fetch product data to display cart items
    async function loadCartItems() {
        const cart = getCart();
        const ids = Object.keys(cart);
        if (ids.length === 0) {
            document.getElementById('place-order-btn').disabled = true;
            return;
        }

        // Fetch products from a simple JSON endpoint — use the existing route
        // Since we don't have a JSON API, we'll use the data attributes from a hidden data block
        // The product data is embedded below in a data script block
        const productData = window.__BEANIE_PRODUCTS__ || [];
        const productMap = {};
        productData.forEach(function(p) { productMap[p.id] = p; });

        const list = document.getElementById('cart-items-list');
        const emptyMsg = document.getElementById('empty-cart-msg');
        if (emptyMsg) emptyMsg.remove();

        let total = 0;
        ids.forEach(function(id) {
            const qty = cart[id];
            const p = productMap[id] || productMap[parseInt(id)];
            if (!p) return;
            const lineTotal = p.price * qty;
            total += lineTotal;
            const div = document.createElement('div');
            div.className = 'flex items-center justify-between py-2 border-b border-coffee-surface last:border-0';
            div.innerHTML =
                '<div class="flex items-center gap-3">' +
                    '<span class="text-2xl">☕</span>' +
                    '<div><div class="font-medium text-coffee-text">' + p.name + '</div>' +
                    '<div class="text-coffee-muted text-sm">× ' + qty + '</div></div>' +
                '</div>' +
                '<span class="font-semibold text-coffee-primary">RM ' + lineTotal.toFixed(2) + '</span>';
            list.appendChild(div);
        });

        const subtotalEl = document.getElementById('subtotal-display');
        if (subtotalEl) subtotalEl.textContent = 'RM ' + total.toFixed(2);

        // Populate hidden cart field
        const hiddenInput = document.getElementById('cart-hidden-input');
        if (hiddenInput) hiddenInput.value = JSON.stringify(cart);
    }

    // Payment method card highlight
    document.querySelectorAll('.payment-option input[type="radio"]').forEach(function(radio) {
        radio.addEventListener('change', function() {
            document.querySelectorAll('.payment-card').forEach(function(card) {
                card.classList.remove('border-coffee-primary', 'bg-coffee-surface');
                card.classList.add('border-coffee-muted');
            });
            const card = this.closest('.payment-option').querySelector('.payment-card');
            card.classList.remove('border-coffee-muted');
            card.classList.add('border-coffee-primary', 'bg-coffee-surface');
        });
    });

    // Ensure cart is populated before submit
    document.getElementById('checkout-form').addEventListener('submit', function(e) {
        const cart = getCart();
        if (Object.keys(cart).length === 0) {
            e.preventDefault();
            alert('Your cart is empty.');
            return;
        }
        document.getElementById('cart-hidden-input').value = JSON.stringify(cart);
    });

    // Clear cart on successful order (handled by checking if we're here from success page)
    // The success page will call localStorage.removeItem('beanie_cart')

    loadCartItems();
})();
</script>
@endpush
```

**Note on product data for checkout:** The checkout view needs product names/prices to display cart items. Add a data block to `resources/views/checkout/index.blade.php` just before `@endsection` for scripts — insert this between the `@push('scripts')` opening and the `<script>` block:

```html
<script>
window.__BEANIE_PRODUCTS__ = {!! json_encode(\App\Models\Product::select('id','name','price')->get()->keyBy('id')) !!};
</script>
```

**Important:** This inline data block must appear BEFORE the main script block. Rewrite the `@push('scripts')` section of `checkout/index.blade.php` to be:

```html
@push('scripts')
<script>
window.__BEANIE_PRODUCTS__ = {!! json_encode(\App\Models\Product::select('id','name','price')->get()->keyBy('id')) !!};
</script>
<script>
(function () {
    ... (the full cart script from above) ...
})();
</script>
@endpush
```

- [ ] **Step 6: Run tests**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=CustomerPagesTest
```

Expected: all pass.

- [ ] **Step 7: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add app/Http/Controllers/CheckoutController.php resources/views/checkout/index.blade.php routes/web.php tests/Feature/CustomerPagesTest.php && git commit -m "feat: checkout page with cart review and payment method selector"
```

---

## Task 5: Order Status Page + Update Success View

**Files:**
- Create: `resources/views/orders/status.blade.php`
- Modify: `resources/views/orders/success.blade.php` — extend customer layout
- Modify: `app/Http/Controllers/OrderController.php` — fix empty-orders redirect
- Modify: `tests/Feature/CustomerPagesTest.php` — add order status tests

---

- [ ] **Step 1: Add order status tests**

Open `tests/Feature/CustomerPagesTest.php`. Add:

```php
it('order status redirects unauthenticated users to login', function () {
    $this->get('/order/status')->assertRedirect('/login');
});

it('order status page loads for authenticated users', function () {
    $user = \App\Models\User::factory()->create();
    $this->actingAs($user)->get('/order/status')->assertStatus(200);
});
```

Run — the second test likely fails because `OrderController@status` redirects to menus when there are no orders:
```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=CustomerPagesTest
```

- [ ] **Step 2: Fix OrderController@status to not redirect on empty orders**

Open `app/Http/Controllers/OrderController.php`. Replace the `status()` method:

```php
public function status()
{
    $orders = auth()->user()->orders()->with('orderItems')->latest()->get();
    return view('orders.status', compact('orders'));
}
```

- [ ] **Step 3: Run tests — expect pass**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=CustomerPagesTest
```

Expected: all pass.

- [ ] **Step 4: Create the order status view**

Create `resources/views/orders/status.blade.php`:

```html
@extends('layouts.customer')

@section('title', 'My Orders')

@section('content')
<div class="max-w-3xl mx-auto px-4 py-10">

    <h1 class="text-3xl font-bold font-serif text-coffee-text mb-2">My Orders</h1>
    <p class="text-coffee-muted mb-8">Track the status of your Beanie orders.</p>

    @if($orders->isEmpty())
        <div class="bg-coffee-surface rounded-2xl p-12 text-center">
            <div class="text-6xl mb-4">☕</div>
            <h2 class="text-xl font-bold text-coffee-text mb-2">No orders yet</h2>
            <p class="text-coffee-muted mb-6">Looks like you haven't ordered anything. Time to fix that!</p>
            <a href="{{ route('menus') }}"
               class="inline-block bg-coffee-primary text-white px-6 py-3 rounded-full font-semibold hover:bg-coffee-accent transition-colors">
                Browse Menu →
            </a>
        </div>
    @else
        <div class="space-y-4">
            @foreach($orders as $order)
            <div class="bg-white rounded-2xl shadow-md overflow-hidden">
                <div class="p-5">
                    {{-- Order header --}}
                    <div class="flex items-start justify-between mb-4">
                        <div>
                            <h3 class="font-bold text-coffee-text">Order #{{ $order->id }}</h3>
                            <p class="text-coffee-muted text-sm">{{ $order->created_at->format('d M Y, h:i A') }}</p>
                        </div>
                        @php
                            $statusColors = [
                                'pending'    => 'bg-amber-100 text-amber-700',
                                'processing' => 'bg-blue-100 text-blue-700',
                                'completed'  => 'bg-green-100 text-green-700',
                                'cancelled'  => 'bg-red-100 text-red-700',
                            ];
                            $statusColor = $statusColors[$order->status] ?? 'bg-gray-100 text-gray-700';
                        @endphp
                        <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $statusColor }} capitalize">
                            {{ $order->status }}
                        </span>
                    </div>

                    {{-- Items list --}}
                    <div class="space-y-1 mb-4">
                        @foreach($order->orderItems as $item)
                        <div class="flex justify-between text-sm">
                            <span class="text-coffee-text">{{ $item->product_name }} × {{ $item->quantity }}</span>
                            <span class="text-coffee-muted">RM {{ number_format($item->price * $item->quantity, 2) }}</span>
                        </div>
                        @endforeach
                    </div>

                    {{-- Total --}}
                    <div class="border-t border-coffee-surface pt-3 flex justify-between">
                        <span class="font-semibold text-coffee-text">Total</span>
                        <span class="font-bold text-coffee-primary">RM {{ number_format($order->total, 2) }}</span>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
```

- [ ] **Step 5: Update the order success view to extend customer layout**

Replace `resources/views/orders/success.blade.php`:

```html
@extends('layouts.customer')

@section('title', 'Order Confirmed')

@section('content')
<div class="min-h-[60vh] flex items-center justify-center px-4 py-16">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-lg p-10 text-center">
        <div class="text-7xl mb-4">☕</div>
        <h1 class="text-3xl font-bold font-serif text-coffee-text mb-2">Order Confirmed!</h1>
        <p class="text-coffee-muted mb-8">Thank you for your order. We'll have it ready for you shortly.</p>

        <div class="flex flex-col gap-3">
            <a href="{{ route('order.status') }}"
               class="bg-coffee-primary text-white px-6 py-3 rounded-full font-semibold hover:bg-coffee-accent transition-colors">
                View My Orders
            </a>
            <a href="{{ route('menus') }}"
               class="bg-coffee-surface text-coffee-text px-6 py-3 rounded-full font-semibold hover:bg-coffee-muted transition-colors border border-coffee-muted">
                Back to Menu
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Clear cart on arriving at success page
    localStorage.removeItem('beanie_cart');
</script>
@endpush
```

- [ ] **Step 6: Run all tests**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=CustomerPagesTest
```

Expected: all tests pass.

- [ ] **Step 7: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add resources/views/orders/status.blade.php resources/views/orders/success.blade.php app/Http/Controllers/OrderController.php tests/Feature/CustomerPagesTest.php && git commit -m "feat: order status page and update success view to use customer layout"
```

---

## Task 6: Auth Pages Restyle

**Files:**
- Modify: `resources/views/auth/login.blade.php`
- Modify: `resources/views/auth/register.blade.php` (or `resources/views/register.blade.php` — check which exists)
- Modify: `tests/Feature/CustomerPagesTest.php` — add auth page tests

---

- [ ] **Step 1: Add auth page tests**

Open `tests/Feature/CustomerPagesTest.php`. Add:

```php
it('login page loads successfully', function () {
    $this->get('/login')->assertStatus(200);
});

it('register page loads successfully', function () {
    $this->get('/register')->assertStatus(200);
});
```

Run:
```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=CustomerPagesTest
```

Expected: both pass (pages already exist, just need restyling).

- [ ] **Step 2: Restyle the login page**

Replace `resources/views/auth/login.blade.php`:

```html
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Beanie Coffee</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-coffee-bg min-h-screen flex items-center justify-center px-4">

    <div class="w-full max-w-md">
        {{-- Logo --}}
        <div class="text-center mb-8">
            <a href="{{ route('welcome') }}" class="text-4xl font-bold font-serif text-coffee-text">☕ Beanie.</a>
            <p class="text-coffee-muted mt-1 text-sm">Welcome back — sign in to order</p>
        </div>

        <div class="bg-white rounded-2xl shadow-lg p-8">
            @if (session('status'))
                <div class="mb-4 text-sm text-green-700 bg-green-100 px-4 py-3 rounded-lg">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 text-sm text-red-700 bg-red-100 px-4 py-3 rounded-lg">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-semibold text-coffee-text mb-1">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                           class="w-full border border-coffee-muted rounded-xl px-4 py-2.5 bg-coffee-bg text-coffee-text focus:outline-none focus:border-coffee-primary focus:ring-1 focus:ring-coffee-primary transition-colors">
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-coffee-text mb-1">Password</label>
                    <input type="password" name="password" id="password" required
                           class="w-full border border-coffee-muted rounded-xl px-4 py-2.5 bg-coffee-bg text-coffee-text focus:outline-none focus:border-coffee-primary focus:ring-1 focus:ring-coffee-primary transition-colors">
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 text-sm text-coffee-text">
                        <input type="checkbox" name="remember" id="remember"
                               class="h-4 w-4 rounded border-coffee-muted text-coffee-primary focus:ring-coffee-primary">
                        Remember me
                    </label>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="text-sm text-coffee-primary hover:text-coffee-accent transition-colors">
                            Forgot password?
                        </a>
                    @endif
                </div>

                <button type="submit"
                        class="w-full bg-coffee-primary text-white py-3 rounded-xl font-semibold hover:bg-coffee-accent transition-colors">
                    Sign In
                </button>

                <p class="text-center text-sm text-coffee-muted">
                    Don't have an account?
                    <a href="{{ route('register') }}" class="text-coffee-primary font-medium hover:text-coffee-accent transition-colors">Register</a>
                </p>
            </form>
        </div>
    </div>

</body>
</html>
```

- [ ] **Step 3: Find the register view and restyle it**

Check which file handles the register page:

```
cd D:\Projects\WebAppProject\Beanie && php artisan route:list --name=register
```

Then check if `resources/views/auth/register.blade.php` or `resources/views/register.blade.php` exists. Read whichever one exists.

If `resources/views/register.blade.php` exists, replace it. If `resources/views/auth/register.blade.php` exists, replace that. If neither exists, create `resources/views/auth/register.blade.php`.

Replace/create the register view with:

```html
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — Beanie Coffee</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-coffee-bg min-h-screen flex items-center justify-center px-4 py-10">

    <div class="w-full max-w-md">
        {{-- Logo --}}
        <div class="text-center mb-8">
            <a href="{{ route('welcome') }}" class="text-4xl font-bold font-serif text-coffee-text">☕ Beanie.</a>
            <p class="text-coffee-muted mt-1 text-sm">Create your account to start ordering</p>
        </div>

        <div class="bg-white rounded-2xl shadow-lg p-8">
            @if ($errors->any())
                <div class="mb-4 text-sm text-red-700 bg-red-100 px-4 py-3 rounded-lg">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="name" class="block text-sm font-semibold text-coffee-text mb-1">Name</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" required autofocus
                           class="w-full border border-coffee-muted rounded-xl px-4 py-2.5 bg-coffee-bg text-coffee-text focus:outline-none focus:border-coffee-primary focus:ring-1 focus:ring-coffee-primary transition-colors">
                </div>

                <div>
                    <label for="email" class="block text-sm font-semibold text-coffee-text mb-1">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required
                           class="w-full border border-coffee-muted rounded-xl px-4 py-2.5 bg-coffee-bg text-coffee-text focus:outline-none focus:border-coffee-primary focus:ring-1 focus:ring-coffee-primary transition-colors">
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-coffee-text mb-1">Password</label>
                    <input type="password" name="password" id="password" required
                           class="w-full border border-coffee-muted rounded-xl px-4 py-2.5 bg-coffee-bg text-coffee-text focus:outline-none focus:border-coffee-primary focus:ring-1 focus:ring-coffee-primary transition-colors">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-coffee-text mb-1">Confirm Password</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required
                           class="w-full border border-coffee-muted rounded-xl px-4 py-2.5 bg-coffee-bg text-coffee-text focus:outline-none focus:border-coffee-primary focus:ring-1 focus:ring-coffee-primary transition-colors">
                </div>

                <button type="submit"
                        class="w-full bg-coffee-primary text-white py-3 rounded-xl font-semibold hover:bg-coffee-accent transition-colors">
                    Create Account
                </button>

                <p class="text-center text-sm text-coffee-muted">
                    Already have an account?
                    <a href="{{ route('login') }}" class="text-coffee-primary font-medium hover:text-coffee-accent transition-colors">Sign in</a>
                </p>
            </form>
        </div>
    </div>

</body>
</html>
```

**Note:** If `routes/web.php` has `Route::get('/register', fn() => view('register'))` (pointing to `resources/views/register.blade.php`) AND Fortify also has its own `GET /register` route in `auth.php`, there may be a conflict. Check `routes/auth.php` — if Fortify's route exists there, delete the custom `Route::get('/register', ...)` from `web.php` and put the register view at `resources/views/auth/register.blade.php`. If there's no Fortify route, keep `web.php` pointing to `register.blade.php` and update that file.

- [ ] **Step 4: Run all tests**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test
```

Expected: `CustomerPagesTest` (8 tests) all pass. Phase 1 tests (6) still pass. No regressions.

- [ ] **Step 5: Build assets**

```
cd D:\Projects\WebAppProject\Beanie && npm run build
```

- [ ] **Step 6: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add resources/views/auth/login.blade.php resources/views/auth/register.blade.php resources/views/register.blade.php tests/Feature/CustomerPagesTest.php && git commit -m "feat: restyle login and register pages to Warm and Artisan palette"
```

(Git will ignore files that don't exist — only the ones that exist will be staged.)

---

## Final Check: Run All Phase 2 Tests

- [ ] **Run the full test suite**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test
```

Expected:
- `AdminMiddlewareTest` — 3 passing
- `StockValidationTest` — 3 passing
- `CustomerPagesTest` — 8 passing

If any test fails, do not proceed to Phase 3.

---

## Phase 2 Complete ✓

The app now has:
- Warm & Artisan colour system wired into Tailwind
- Sticky navbar with cart badge and logout
- Full-screen hero landing page with featured drinks
- Product grid with localStorage cart, qty controls, sold-out state, sticky checkout bar
- Checkout page with cart review, pre-filled user details, payment method selector
- Order status page with per-order cards and colour-coded status badges
- Order success page integrated into the shared layout (clears cart on arrival)
- Login and register pages restyled to match the coffee palette

**Next:** `docs/superpowers/plans/2026-05-15-phase3-admin-ui.md`

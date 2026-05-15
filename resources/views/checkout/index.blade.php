@extends('layouts.customer')

@section('title', 'Checkout')

@section('content')
<div class="max-w-2xl mx-auto px-4 py-10">

    {{-- Progress Bar --}}
    <div class="flex items-center justify-center mb-10">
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
                           class="w-full border border-coffee-muted rounded-xl px-4 py-2 focus:outline-none focus:border-coffee-primary text-coffee-text bg-coffee-bg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-coffee-text mb-1">Email</label>
                    <input type="email" name="email" value="{{ $user->email }}" required
                           class="w-full border border-coffee-muted rounded-xl px-4 py-2 focus:outline-none focus:border-coffee-primary text-coffee-text bg-coffee-bg">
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
                        class="flex-1 bg-coffee-primary text-white py-3 rounded-full font-semibold hover:bg-coffee-accent transition-colors">
                    Place Order →
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.__BEANIE_PRODUCTS__ = {!! json_encode(\App\Models\Product::select('id','name','price')->get()->keyBy('id')) !!};
</script>
<script>
(function () {
    function getCart() {
        try { return JSON.parse(localStorage.getItem('beanie_cart') || '{}'); }
        catch (e) { return {}; }
    }

    const productData = window.__BEANIE_PRODUCTS__ || {};

    function loadCartItems() {
        const cart = getCart();
        const ids = Object.keys(cart);
        const list = document.getElementById('cart-items-list');
        const emptyMsg = document.getElementById('empty-cart-msg');

        if (ids.length === 0) {
            return;
        }

        if (emptyMsg) emptyMsg.remove();

        let total = 0;
        ids.forEach(function(id) {
            const qty = cart[id];
            const p = productData[id] || productData[parseInt(id)];
            if (!p) return;
            const lineTotal = p.price * qty;
            total += lineTotal;
            const div = document.createElement('div');
            div.className = 'flex items-center justify-between py-2 border-b border-coffee-surface last:border-0';
            div.innerHTML =
                '<div class="flex items-center gap-3">' +
                    '<span class="text-2xl">☕</span>' +
                    '<div><div class="font-medium text-coffee-text">' + escapeHtml(p.name) + '</div>' +
                    '<div class="text-coffee-muted text-sm">× ' + parseInt(qty) + '</div></div>' +
                '</div>' +
                '<span class="font-semibold text-coffee-primary">RM ' + lineTotal.toFixed(2) + '</span>';
            list.appendChild(div);
        });

        const subtotalEl = document.getElementById('subtotal-display');
        if (subtotalEl) subtotalEl.textContent = 'RM ' + total.toFixed(2);

        const hiddenInput = document.getElementById('cart-hidden-input');
        if (hiddenInput) hiddenInput.value = JSON.stringify(cart);
    }

    function escapeHtml(str) {
        const d = document.createElement('div');
        d.appendChild(document.createTextNode(String(str)));
        return d.innerHTML;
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

    // Populate cart hidden field before submit
    document.getElementById('checkout-form').addEventListener('submit', function(e) {
        const cart = getCart();
        if (Object.keys(cart).length === 0) {
            e.preventDefault();
            alert('Your cart is empty. Add some items before checking out.');
            return;
        }
        document.getElementById('cart-hidden-input').value = JSON.stringify(cart);
    });

    loadCartItems();
})();
</script>
@endpush

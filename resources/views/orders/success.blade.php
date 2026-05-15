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
    localStorage.removeItem('beanie_cart');
</script>
@endpush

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

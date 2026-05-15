@extends('admin.layouts.admin')

@section('title', 'Orders')
@section('heading', 'Orders')

@section('content')

@php
    $filter = request('status', 'all');
    $statuses = ['all', 'pending', 'processing', 'completed', 'cancelled'];
    $counts = [
        'all'        => $orders->count(),
        'pending'    => $orders->where('status', 'pending')->count(),
        'processing' => $orders->where('status', 'processing')->count(),
        'completed'  => $orders->where('status', 'completed')->count(),
        'cancelled'  => $orders->where('status', 'cancelled')->count(),
    ];
    $filtered = $filter === 'all' ? $orders : $orders->where('status', $filter);
@endphp

{{-- Filter tabs --}}
<div class="flex gap-2 mb-6 flex-wrap">
    @foreach($statuses as $s)
    <a href="{{ route('admin.orders.index', ['status' => $s]) }}"
       class="px-4 py-1.5 rounded-full text-sm font-medium transition-colors
              {{ $filter === $s ? 'bg-coffee-primary text-white' : 'bg-white text-coffee-text border border-coffee-muted hover:border-coffee-primary' }}">
        {{ ucfirst($s) }} <span class="opacity-70">({{ $counts[$s] }})</span>
    </a>
    @endforeach
</div>

@if(session('success'))
    <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded text-sm">{{ session('success') }}</div>
@endif

<div class="bg-white rounded-xl shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-coffee-surface">
            <tr class="text-coffee-text">
                <th class="px-5 py-3 text-left font-semibold">ID</th>
                <th class="px-5 py-3 text-left font-semibold">Customer</th>
                <th class="px-5 py-3 text-left font-semibold">Items</th>
                <th class="px-5 py-3 text-left font-semibold">Total</th>
                <th class="px-5 py-3 text-left font-semibold">Date</th>
                <th class="px-5 py-3 text-left font-semibold">Status</th>
                <th class="px-5 py-3 text-left font-semibold">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-coffee-surface">
            @forelse($filtered as $order)
            @php
                $badgeColors = [
                    'pending'    => 'bg-amber-100 text-amber-700',
                    'processing' => 'bg-blue-100 text-blue-700',
                    'completed'  => 'bg-green-100 text-green-700',
                    'cancelled'  => 'bg-red-100 text-red-700',
                ];
                $badge = $badgeColors[$order->status] ?? 'bg-gray-100 text-gray-700';
            @endphp
            <tr>
                <td class="px-5 py-3 text-coffee-muted">#{{ $order->id }}</td>
                <td class="px-5 py-3">
                    <div class="font-medium text-coffee-text">{{ $order->customer_name }}</div>
                    <div class="text-coffee-muted text-xs">{{ $order->customer_email }}</div>
                </td>
                <td class="px-5 py-3 text-coffee-muted">{{ $order->orderItems->count() }} items</td>
                <td class="px-5 py-3 text-coffee-primary font-semibold">RM {{ number_format($order->total, 2) }}</td>
                <td class="px-5 py-3 text-coffee-muted">{{ $order->created_at->format('d M Y') }}</td>
                <td class="px-5 py-3">
                    <form method="POST" action="{{ route('admin.orders.updateStatus', $order->id) }}">
                        @csrf @method('PUT')
                        <select name="status" onchange="this.form.submit()"
                                class="border border-coffee-muted rounded-lg px-2 py-1 text-xs bg-coffee-bg focus:outline-none focus:border-coffee-primary">
                            @foreach(['pending','processing','completed','cancelled'] as $s)
                            <option value="{{ $s }}" {{ $order->status === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                    </form>
                </td>
                <td class="px-5 py-3">
                    <form method="POST" action="{{ route('admin.orders.destroy', $order->id) }}"
                          onsubmit="return confirm('Delete order #{{ $order->id }}?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-red-600 hover:text-red-800 text-xs font-medium">Delete</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="px-5 py-10 text-center text-coffee-muted">No orders found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@endsection

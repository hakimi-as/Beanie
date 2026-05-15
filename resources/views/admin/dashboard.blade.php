@extends('admin.layouts.admin')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')

{{-- KPI Cards --}}
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-coffee-primary">
        <p class="text-coffee-muted text-xs font-semibold uppercase tracking-wide mb-1">Total Revenue</p>
        <p class="text-2xl font-bold text-coffee-text">RM {{ number_format($totalRevenue, 2) }}</p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-blue-400">
        <p class="text-coffee-muted text-xs font-semibold uppercase tracking-wide mb-1">Orders Today</p>
        <p class="text-2xl font-bold text-coffee-text">{{ $todayOrders }}</p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 {{ $lowStockCount > 0 ? 'border-red-500' : 'border-green-400' }}">
        <p class="text-coffee-muted text-xs font-semibold uppercase tracking-wide mb-1">Low Stock</p>
        <p class="text-2xl font-bold {{ $lowStockCount > 0 ? 'text-red-600' : 'text-coffee-text' }}">{{ $lowStockCount }}</p>
        @if($lowStockCount > 0)
            <p class="text-xs text-red-500 mt-0.5">products need restocking</p>
        @endif
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 {{ $unreadFeedback > 0 ? 'border-amber-400' : 'border-green-400' }}">
        <p class="text-coffee-muted text-xs font-semibold uppercase tracking-wide mb-1">Unread Feedback</p>
        <p class="text-2xl font-bold {{ $unreadFeedback > 0 ? 'text-amber-600' : 'text-coffee-text' }}">{{ $unreadFeedback }}</p>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-8">
    {{-- Weekly Orders Chart --}}
    <div class="xl:col-span-2 bg-white rounded-xl shadow-sm p-6">
        <h2 class="font-bold text-coffee-text mb-4">Orders — Last 7 Days</h2>
        @php $maxCount = max(max(array_column($weeklyData, 'count')), 1); @endphp
        <div class="flex items-end gap-3 h-40">
            @foreach($weeklyData as $day)
            <div class="flex-1 flex flex-col items-center gap-1">
                <span class="text-xs text-coffee-muted">{{ $day['count'] ?: '' }}</span>
                <div class="w-full bg-coffee-primary rounded-t transition-all"
                     style="height: {{ max(4, round(($day['count'] / $maxCount) * 120)) }}px;"></div>
                <span class="text-xs text-coffee-muted font-medium">{{ $day['label'] }}</span>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Top Sellers --}}
    <div class="bg-white rounded-xl shadow-sm p-6">
        <h2 class="font-bold text-coffee-text mb-4">Top Sellers This Week</h2>
        @if($topSellers->isEmpty())
            <p class="text-coffee-muted text-sm">No sales data yet.</p>
        @else
            @php $maxQty = $topSellers->first()->total_qty ?: 1; @endphp
            <div class="space-y-3">
                @foreach($topSellers as $i => $item)
                <div>
                    <div class="flex justify-between text-sm mb-1">
                        <span class="text-coffee-text font-medium">{{ ['🥇','🥈','🥉','🏅'][$i] ?? '·' }} {{ $item->product_name }}</span>
                        <span class="text-coffee-muted">{{ $item->total_qty }}</span>
                    </div>
                    <div class="h-1.5 bg-coffee-surface rounded-full">
                        <div class="h-1.5 bg-coffee-primary rounded-full"
                             style="width: {{ round(($item->total_qty / $maxQty) * 100) }}%"></div>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

{{-- Pending Orders Queue --}}
<div class="bg-white rounded-xl shadow-sm p-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="font-bold text-coffee-text">Pending Orders</h2>
        <a href="{{ route('admin.orders.index') }}" class="text-coffee-primary text-sm hover:text-coffee-accent transition-colors">View All Orders →</a>
    </div>
    @if($pendingOrders->isEmpty())
        <p class="text-coffee-muted text-sm">No pending orders.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-coffee-surface text-coffee-muted">
                        <th class="pb-2 text-left font-semibold">Order</th>
                        <th class="pb-2 text-left font-semibold">Customer</th>
                        <th class="pb-2 text-left font-semibold">Total</th>
                        <th class="pb-2 text-left font-semibold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee-surface">
                    @foreach($pendingOrders as $order)
                    <tr>
                        <td class="py-2 text-coffee-text">#{{ $order->id }}</td>
                        <td class="py-2 text-coffee-text">{{ $order->customer_name }}</td>
                        <td class="py-2 text-coffee-primary font-semibold">RM {{ number_format($order->total, 2) }}</td>
                        <td class="py-2">
                            <form method="POST" action="{{ route('admin.orders.updateStatus', $order->id) }}">
                                @csrf @method('PUT')
                                <input type="hidden" name="status" value="completed">
                                <button type="submit"
                                        class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-xs font-semibold hover:bg-green-200 transition-colors">
                                    ✓ Mark Complete
                                </button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@endsection

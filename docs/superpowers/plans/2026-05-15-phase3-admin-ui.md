# Beanie Phase 3 — Admin Panel Redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace the bare-bones admin panel with a professional management interface — labelled sidebar, analytics dashboard with KPIs and chart, and fully redesigned pages for products, orders, users, and feedback.

**Architecture:** New `admin.blade.php` layout with a fixed 200px sidebar. Each admin controller is updated to pass the data its page needs. The sidebar badge counts (pending orders, unread feedback) are computed inline in the layout via direct Eloquent queries — a view composer will be added in Phase 4. The `is_read` column on `contact_forms` is added via migration before the layout references it.

**Tech Stack:** Laravel 12, Blade, Tailwind CSS (Vite-compiled, coffee tokens already available), Pest.

---

## Known Bugs to Fix in This Phase

| Bug | Location | Fix |
|-----|----------|-----|
| `ContactFormController@index` passes no data to view | `app/Http/Controllers/Admin/ContactFormController.php` | Pass `$contactForms` |
| `ContactFormController@destroy` is a stub | Same file | Actually delete the record |
| `Order` model missing `status` in `$fillable` | `app/Models/Order.php` | Add `status` |
| `AdminOrderController@updateStatus` only handles `pending`/`completed` | `app/Http/Controllers/Admin/OrderController.php` | Accept all 4 statuses |
| `DashboardController@index` passes no data | `app/Http/Controllers/Admin/DashboardController.php` | Pass all KPI + chart data |

---

## Design Reference

Sidebar: `bg-coffee-text` (`#2C1A0E`), 256px wide (`w-64`).  
Active item: `bg-coffee-primary` (`#7B3F00`) background.  
Main area: `bg-coffee-bg` page, white card content areas.  
All coffee tokens already compiled — use `coffee-primary`, `coffee-surface`, `coffee-bg`, `coffee-text`, `coffee-accent`, `coffee-muted`.

---

## File Map

| Action | File | Purpose |
|--------|------|---------|
| Create migration | `database/migrations/2026_05_15_000002_add_is_read_to_contact_forms_table.php` | Add `is_read` boolean |
| Modify | `app/Models/ContactForm.php` | Add `is_read` to fillable + default |
| Replace | `resources/views/admin/layouts/admin.blade.php` | New sidebar layout |
| Modify | `app/Http/Controllers/Admin/DashboardController.php` | Pass KPI + chart data |
| Replace | `resources/views/admin/dashboard.blade.php` | Full analytics dashboard |
| Replace | `resources/views/admin/products/index.blade.php` | Redesigned products table |
| Replace | `resources/views/admin/products/create.blade.php` | Styled create form |
| Replace | `resources/views/admin/products/edit.blade.php` | Styled edit form |
| Modify | `app/Http/Controllers/Admin/OrderController.php` | Accept all 4 statuses |
| Modify | `app/Models/Order.php` | Add `status` to fillable |
| Replace | `resources/views/admin/orders/index.blade.php` | Filter tabs + status dropdown |
| Modify | `app/Http/Controllers/Admin/UserController.php` | Add `withCount('orders')` |
| Replace | `resources/views/admin/users/index.blade.php` | Show order count column |
| Modify | `app/Http/Controllers/Admin/ContactFormController.php` | Fix index + destroy + add markRead |
| Modify | `routes/web.php` | Add `contact_forms.markRead` route |
| Replace | `resources/views/admin/contact_forms/index.blade.php` | Cards + mark-as-read toggle |
| Create | `tests/Feature/AdminPagesTest.php` | Smoke tests for all admin pages |

---

## Task 1: `is_read` Migration + New Admin Layout

**Files:**
- Create: `database/migrations/2026_05_15_000002_add_is_read_to_contact_forms_table.php`
- Modify: `app/Models/ContactForm.php`
- Replace: `resources/views/admin/layouts/admin.blade.php`
- Create: `tests/Feature/AdminPagesTest.php`

---

- [ ] **Step 1: Create AdminPagesTest**

Create `tests/Feature/AdminPagesTest.php`:

```php
<?php

use App\Models\User;

function adminUser(): User
{
    $user = User::factory()->create();
    $user->is_admin = true;
    $user->save();
    return $user;
}

it('admin dashboard loads for admin users', function () {
    $this->actingAs(adminUser())->get('/admin')->assertStatus(200);
});
```

Run — expect pass (admin route + controller already work):
```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=AdminPagesTest
```

- [ ] **Step 2: Create the is_read migration**

Create `database/migrations/2026_05_15_000002_add_is_read_to_contact_forms_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_forms', function (Blueprint $table) {
            $table->boolean('is_read')->default(false)->after('message');
        });
    }

    public function down(): void
    {
        Schema::table('contact_forms', function (Blueprint $table) {
            $table->dropColumn('is_read');
        });
    }
};
```

- [ ] **Step 3: Run the migration**

```
cd D:\Projects\WebAppProject\Beanie && php artisan migrate
```

Expected: `Migrating: 2026_05_15_000002_add_is_read_to_contact_forms_table` → done.

- [ ] **Step 4: Update ContactForm model**

Read `app/Models/ContactForm.php` first. Add `is_read` to the fillable array:

```php
protected $fillable = ['name', 'email', 'message', 'is_read'];
```

Also add a cast:

```php
protected $casts = ['is_read' => 'boolean'];
```

- [ ] **Step 5: Replace the admin layout**

Replace `resources/views/admin/layouts/admin.blade.php`:

```html
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin') — Beanie Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-coffee-bg text-coffee-text font-sans flex min-h-screen">

    {{-- Sidebar --}}
    <aside class="w-64 bg-coffee-text text-coffee-muted flex flex-col min-h-screen fixed top-0 left-0 z-30">
        {{-- Logo --}}
        <div class="px-6 py-5 border-b border-white/10">
            <span class="text-coffee-surface font-bold font-serif text-xl">☕ Beanie Admin</span>
        </div>

        {{-- Nav --}}
        @php
            $pendingCount = \App\Models\Order::where('status', 'pending')->count();
            $unreadCount  = \App\Models\ContactForm::where('is_read', false)->count();
        @endphp

        <nav class="flex-1 py-4 space-y-1 px-3">
            <a href="{{ route('admin.dashboard') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-coffee-primary text-white' : 'hover:bg-white/10 text-coffee-muted hover:text-coffee-surface' }}">
                <span class="text-lg">📊</span>
                <span class="font-medium text-sm">Dashboard</span>
            </a>

            <a href="{{ route('admin.products.index') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors {{ request()->routeIs('admin.products*') ? 'bg-coffee-primary text-white' : 'hover:bg-white/10 text-coffee-muted hover:text-coffee-surface' }}">
                <span class="text-lg">📦</span>
                <span class="font-medium text-sm">Products</span>
            </a>

            <a href="{{ route('admin.orders.index') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors {{ request()->routeIs('admin.orders*') ? 'bg-coffee-primary text-white' : 'hover:bg-white/10 text-coffee-muted hover:text-coffee-surface' }}">
                <span class="text-lg">🧾</span>
                <span class="font-medium text-sm">Orders</span>
                @if($pendingCount > 0)
                    <span class="ml-auto bg-amber-500 text-white text-xs font-bold px-2 py-0.5 rounded-full">{{ $pendingCount }}</span>
                @endif
            </a>

            <a href="{{ route('admin.users.index') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors {{ request()->routeIs('admin.users*') ? 'bg-coffee-primary text-white' : 'hover:bg-white/10 text-coffee-muted hover:text-coffee-surface' }}">
                <span class="text-lg">👥</span>
                <span class="font-medium text-sm">Users</span>
            </a>

            <a href="{{ route('admin.contact_forms.index') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors {{ request()->routeIs('admin.contact_forms*') ? 'bg-coffee-primary text-white' : 'hover:bg-white/10 text-coffee-muted hover:text-coffee-surface' }}">
                <span class="text-lg">💬</span>
                <span class="font-medium text-sm">Feedback</span>
                @if($unreadCount > 0)
                    <span class="ml-auto bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-full">{{ $unreadCount }}</span>
                @endif
            </a>
        </nav>

        {{-- Logout --}}
        <div class="px-3 py-4 border-t border-white/10">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-coffee-muted hover:bg-white/10 hover:text-coffee-surface transition-colors">
                    <span class="text-lg">🚪</span>
                    <span class="font-medium text-sm">Logout</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Main content --}}
    <div class="ml-64 flex-1 min-h-screen">
        {{-- Top bar --}}
        <header class="bg-white border-b border-coffee-surface px-8 py-4 flex items-center justify-between">
            <h1 class="text-lg font-bold text-coffee-text">@yield('heading', 'Admin Panel')</h1>
            <span class="text-sm text-coffee-muted">{{ auth()->user()->name }}</span>
        </header>

        {{-- Flash messages --}}
        @if (session('success'))
            <div class="mx-8 mt-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mx-8 mt-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                {{ session('error') }}
            </div>
        @endif

        {{-- Page content --}}
        <main class="p-8">
            @yield('content')
        </main>
    </div>

</body>
</html>
```

- [ ] **Step 6: Run tests**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=AdminPagesTest
```

Expected: 1 test passes.

- [ ] **Step 7: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add database/migrations/2026_05_15_000002_add_is_read_to_contact_forms_table.php app/Models/ContactForm.php resources/views/admin/layouts/admin.blade.php tests/Feature/AdminPagesTest.php && git commit -m "feat: add is_read migration and redesign admin sidebar layout"
```

---

## Task 2: Admin Dashboard

**Files:**
- Modify: `app/Http/Controllers/Admin/DashboardController.php`
- Replace: `resources/views/admin/dashboard.blade.php`
- Modify: `tests/Feature/AdminPagesTest.php` — verify dashboard view data

---

- [ ] **Step 1: Read DashboardController.php**

Read `app/Http/Controllers/Admin/DashboardController.php` to see its current structure.

- [ ] **Step 2: Update DashboardController@index**

Replace the entire file:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactForm;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $totalRevenue = Order::where('status', '!=', 'cancelled')->sum('total');
        $todayOrders  = Order::whereDate('created_at', today())->count();
        $lowStockCount = Product::where('quantity', '<', 5)->count();
        $unreadFeedback = ContactForm::where('is_read', false)->count();

        // Last 7 days order counts (keyed by date string Y-m-d)
        $raw = Order::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->groupBy('date')
            ->pluck('count', 'date');

        $weeklyData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $weeklyData[] = [
                'label' => now()->subDays($i)->format('D'),
                'count' => $raw[$date] ?? 0,
            ];
        }

        $pendingOrders = Order::where('status', 'pending')
            ->with('user')
            ->latest()
            ->take(5)
            ->get();

        $topSellers = OrderItem::select('product_name', DB::raw('SUM(quantity) as total_qty'))
            ->groupBy('product_name')
            ->orderByDesc('total_qty')
            ->take(4)
            ->get();

        return view('admin.dashboard', compact(
            'totalRevenue', 'todayOrders', 'lowStockCount', 'unreadFeedback',
            'weeklyData', 'pendingOrders', 'topSellers'
        ));
    }
}
```

- [ ] **Step 3: Replace dashboard.blade.php**

Replace `resources/views/admin/dashboard.blade.php`:

```html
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
        @php $maxCount = max(array_column($weeklyData, 'count'), 1); @endphp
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
```

- [ ] **Step 4: Run tests**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=AdminPagesTest
```

Expected: 1 test passes.

- [ ] **Step 5: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add app/Http/Controllers/Admin/DashboardController.php resources/views/admin/dashboard.blade.php && git commit -m "feat: admin analytics dashboard with KPIs, chart, pending queue, top sellers"
```

---

## Task 3: Admin Products Page

**Files:**
- Replace: `resources/views/admin/products/index.blade.php`
- Replace: `resources/views/admin/products/create.blade.php`
- Replace: `resources/views/admin/products/edit.blade.php`
- Modify: `tests/Feature/AdminPagesTest.php` — add products page test

---

- [ ] **Step 1: Add products page test**

Append to `tests/Feature/AdminPagesTest.php`:

```php
it('admin products page loads', function () {
    $this->actingAs(adminUser())->get('/admin/products')->assertStatus(200);
});
```

Run:
```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=AdminPagesTest
```

Expected: 2 tests pass.

- [ ] **Step 2: Replace products/index.blade.php**

Replace `resources/views/admin/products/index.blade.php`:

```html
@extends('admin.layouts.admin')

@section('title', 'Products')
@section('heading', 'Products')

@section('content')

<div class="flex items-center justify-between mb-6">
    <p class="text-coffee-muted text-sm">{{ $products->count() }} products total</p>
    <a href="{{ route('admin.products.create') }}"
       class="bg-coffee-primary text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-coffee-accent transition-colors">
        + Add Product
    </a>
</div>

@if(session('success'))
    <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('success') }}</div>
@endif

<div class="bg-white rounded-xl shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-coffee-surface">
            <tr class="text-coffee-text">
                <th class="px-5 py-3 text-left font-semibold">Name</th>
                <th class="px-5 py-3 text-left font-semibold">Price</th>
                <th class="px-5 py-3 text-left font-semibold">Stock</th>
                <th class="px-5 py-3 text-left font-semibold">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-coffee-surface">
            @forelse($products as $product)
            <tr class="{{ $product->quantity < 5 ? 'border-l-4 border-amber-400' : '' }}">
                <td class="px-5 py-3">
                    <div class="font-medium text-coffee-text">{{ $product->name }}</div>
                    <div class="text-coffee-muted text-xs mt-0.5 truncate max-w-xs">{{ $product->desc }}</div>
                </td>
                <td class="px-5 py-3 text-coffee-primary font-semibold">RM {{ number_format($product->price, 2) }}</td>
                <td class="px-5 py-3">
                    <form method="POST" action="{{ route('admin.products.updateQuantity', $product->id) }}" class="flex items-center gap-2">
                        @csrf @method('PUT')
                        <input type="number" name="quantity" value="{{ $product->quantity }}" min="0"
                               class="w-20 border border-coffee-muted rounded-lg px-2 py-1 text-sm text-coffee-text text-center focus:outline-none focus:border-coffee-primary">
                        <button type="submit"
                                class="text-xs bg-coffee-surface text-coffee-text px-2 py-1 rounded hover:bg-coffee-muted transition-colors">
                            Set
                        </button>
                        @if($product->quantity < 5)
                            <span class="text-xs text-amber-600 font-medium">Low</span>
                        @endif
                    </form>
                </td>
                <td class="px-5 py-3">
                    <div class="flex items-center gap-2">
                        <a href="{{ route('admin.products.edit', $product->id) }}"
                           class="text-blue-600 hover:text-blue-800 text-xs font-medium">Edit</a>
                        <form method="POST" action="{{ route('admin.products.destroy', $product->id) }}"
                              onsubmit="return confirm('Delete {{ addslashes($product->name) }}?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-600 hover:text-red-800 text-xs font-medium">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="px-5 py-10 text-center text-coffee-muted">No products yet.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@endsection
```

- [ ] **Step 3: Read create.blade.php and edit.blade.php**

Read both files before replacing to understand existing structure.

- [ ] **Step 4: Replace products/create.blade.php**

Replace `resources/views/admin/products/create.blade.php`:

```html
@extends('admin.layouts.admin')

@section('title', 'Add Product')
@section('heading', 'Add Product')

@section('content')
<div class="max-w-xl">
    <div class="bg-white rounded-xl shadow-sm p-6">
        @if($errors->any())
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded text-sm">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div>
                <label class="block text-sm font-semibold text-coffee-text mb-1">Name</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="w-full border border-coffee-muted rounded-lg px-3 py-2 text-coffee-text bg-coffee-bg focus:outline-none focus:border-coffee-primary">
            </div>

            <div>
                <label class="block text-sm font-semibold text-coffee-text mb-1">Description</label>
                <textarea name="desc" rows="3"
                          class="w-full border border-coffee-muted rounded-lg px-3 py-2 text-coffee-text bg-coffee-bg focus:outline-none focus:border-coffee-primary">{{ old('desc') }}</textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-coffee-text mb-1">Price (RM)</label>
                    <input type="number" name="price" value="{{ old('price') }}" step="0.01" min="0" required
                           class="w-full border border-coffee-muted rounded-lg px-3 py-2 text-coffee-text bg-coffee-bg focus:outline-none focus:border-coffee-primary">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-coffee-text mb-1">Initial Stock</label>
                    <input type="number" name="quantity" value="{{ old('quantity', 20) }}" min="0" required
                           class="w-full border border-coffee-muted rounded-lg px-3 py-2 text-coffee-text bg-coffee-bg focus:outline-none focus:border-coffee-primary">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-coffee-text mb-1">Product Image</label>
                <input type="file" name="img" accept="image/jpeg,image/png"
                       class="w-full text-sm text-coffee-muted file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-coffee-surface file:text-coffee-text hover:file:bg-coffee-muted">
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit"
                        class="bg-coffee-primary text-white px-5 py-2 rounded-lg font-semibold hover:bg-coffee-accent transition-colors">
                    Add Product
                </button>
                <a href="{{ route('admin.products.index') }}"
                   class="border border-coffee-muted text-coffee-text px-5 py-2 rounded-lg font-semibold hover:bg-coffee-surface transition-colors">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
```

**Note:** The `ProductController@store` validates `name`, `desc`, `price`, `img` but does not handle `quantity`. Read `app/Http/Controllers/admin/ProductController.php` to check if `quantity` is in the store logic. If not, add `'quantity' => 'required|integer|min:0'` to the validation and `$request->only('name', 'desc', 'price', 'quantity')` to the data array, then `Product::create($data)`.

- [ ] **Step 5: Replace products/edit.blade.php**

Replace `resources/views/admin/products/edit.blade.php`:

```html
@extends('admin.layouts.admin')

@section('title', 'Edit Product')
@section('heading', 'Edit Product')

@section('content')
<div class="max-w-xl">
    <div class="bg-white rounded-xl shadow-sm p-6">
        @if($errors->any())
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded text-sm">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.products.update', $product->id) }}" enctype="multipart/form-data" class="space-y-4">
            @csrf @method('PUT')

            <div>
                <label class="block text-sm font-semibold text-coffee-text mb-1">Name</label>
                <input type="text" name="name" value="{{ old('name', $product->name) }}" required
                       class="w-full border border-coffee-muted rounded-lg px-3 py-2 text-coffee-text bg-coffee-bg focus:outline-none focus:border-coffee-primary">
            </div>

            <div>
                <label class="block text-sm font-semibold text-coffee-text mb-1">Description</label>
                <textarea name="desc" rows="3"
                          class="w-full border border-coffee-muted rounded-lg px-3 py-2 text-coffee-text bg-coffee-bg focus:outline-none focus:border-coffee-primary">{{ old('desc', $product->desc) }}</textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-coffee-text mb-1">Price (RM)</label>
                    <input type="number" name="price" value="{{ old('price', $product->price) }}" step="0.01" min="0" required
                           class="w-full border border-coffee-muted rounded-lg px-3 py-2 text-coffee-text bg-coffee-bg focus:outline-none focus:border-coffee-primary">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-coffee-text mb-1">Stock</label>
                    <input type="number" name="quantity" value="{{ old('quantity', $product->quantity) }}" min="0"
                           class="w-full border border-coffee-muted rounded-lg px-3 py-2 text-coffee-text bg-coffee-bg focus:outline-none focus:border-coffee-primary">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-coffee-text mb-1">Product Image</label>
                @if($product->img)
                    <p class="text-xs text-coffee-muted mb-1">Current: {{ $product->img }}</p>
                @endif
                <input type="file" name="img" accept="image/jpeg,image/png"
                       class="w-full text-sm text-coffee-muted file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-coffee-surface file:text-coffee-text hover:file:bg-coffee-muted">
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit"
                        class="bg-coffee-primary text-white px-5 py-2 rounded-lg font-semibold hover:bg-coffee-accent transition-colors">
                    Save Changes
                </button>
                <a href="{{ route('admin.products.index') }}"
                   class="border border-coffee-muted text-coffee-text px-5 py-2 rounded-lg font-semibold hover:bg-coffee-surface transition-colors">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
```

- [ ] **Step 6: Check ProductController for quantity in store/update**

Read `app/Http/Controllers/admin/ProductController.php`. If `quantity` is not included in `store()` or `update()`, add it:

In `store()`, update validation to add:
```php
'quantity' => 'required|integer|min:0',
```
And update data extraction to:
```php
$data = $request->only('name', 'desc', 'price', 'quantity');
```

In `update()`, similarly add `quantity` to validation and `$request->only(...)`.

- [ ] **Step 7: Run tests**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=AdminPagesTest
```

Expected: 2 tests pass.

- [ ] **Step 8: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add resources/views/admin/products/index.blade.php resources/views/admin/products/create.blade.php resources/views/admin/products/edit.blade.php app/Http/Controllers/admin/ProductController.php && git commit -m "feat: redesign admin products pages"
```

---

## Task 4: Admin Orders Page

**Files:**
- Modify: `app/Models/Order.php` — add `status` to fillable
- Modify: `app/Http/Controllers/Admin/OrderController.php` — accept all 4 statuses
- Replace: `resources/views/admin/orders/index.blade.php`
- Modify: `tests/Feature/AdminPagesTest.php` — add orders test

---

- [ ] **Step 1: Add orders page test**

Append to `tests/Feature/AdminPagesTest.php`:

```php
it('admin orders page loads', function () {
    $this->actingAs(adminUser())->get('/admin/orders')->assertStatus(200);
});
```

Run:
```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=AdminPagesTest
```

- [ ] **Step 2: Add status to Order model fillable**

Read `app/Models/Order.php`. Add `'status'` to the `$fillable` array:

```php
protected $fillable = [
    'user_id',
    'customer_name',
    'customer_email',
    'total',
    'payment_method',
    'status',
];
```

- [ ] **Step 3: Update AdminOrderController@updateStatus**

Read `app/Http/Controllers/Admin/OrderController.php`. Replace the `updateStatus()` method:

```php
public function updateStatus(Request $request, $orderId)
{
    $request->validate([
        'status' => 'required|in:pending,processing,completed,cancelled',
    ]);

    $order = Order::findOrFail($orderId);
    $order->status = $request->status;
    $order->save();

    return redirect()->back()->with('success', 'Order status updated.');
}
```

- [ ] **Step 4: Replace orders/index.blade.php**

Replace `resources/views/admin/orders/index.blade.php`:

```html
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
```

**Note:** The filter tab links pass `?status=xxx` as a query parameter. The `AdminOrderController@index` currently passes all orders — it doesn't filter by status in the controller; filtering is done client-side in the view using a Blade `$filtered` collection. This is fine for now since paginated filtering would need a controller change; the current approach works for moderate datasets.

- [ ] **Step 5: Run tests**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=AdminPagesTest
```

Expected: 3 tests pass.

- [ ] **Step 6: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add app/Models/Order.php app/Http/Controllers/Admin/OrderController.php resources/views/admin/orders/index.blade.php && git commit -m "feat: redesign admin orders page with filter tabs and 4-state status"
```

---

## Task 5: Admin Users Page

**Files:**
- Modify: `app/Http/Controllers/Admin/UserController.php` — add `withCount('orders')`
- Replace: `resources/views/admin/users/index.blade.php`
- Modify: `tests/Feature/AdminPagesTest.php` — add users test

---

- [ ] **Step 1: Add users page test**

Append to `tests/Feature/AdminPagesTest.php`:

```php
it('admin users page loads', function () {
    $this->actingAs(adminUser())->get('/admin/users')->assertStatus(200);
});
```

Run:
```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=AdminPagesTest
```

- [ ] **Step 2: Update UserController@index**

Read `app/Http/Controllers/Admin/UserController.php`. Replace the `index()` method:

```php
public function index()
{
    $users = \App\Models\User::withCount('orders')->latest()->get();
    return view('admin.users.index', compact('users'));
}
```

- [ ] **Step 3: Replace users/index.blade.php**

Replace `resources/views/admin/users/index.blade.php`:

```html
@extends('admin.layouts.admin')

@section('title', 'Users')
@section('heading', 'Users')

@section('content')

<div class="bg-white rounded-xl shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-coffee-surface">
            <tr class="text-coffee-text">
                <th class="px-5 py-3 text-left font-semibold">ID</th>
                <th class="px-5 py-3 text-left font-semibold">Name</th>
                <th class="px-5 py-3 text-left font-semibold">Email</th>
                <th class="px-5 py-3 text-left font-semibold">Joined</th>
                <th class="px-5 py-3 text-left font-semibold">Orders</th>
                <th class="px-5 py-3 text-left font-semibold">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-coffee-surface">
            @forelse($users as $user)
            <tr>
                <td class="px-5 py-3 text-coffee-muted">{{ $user->id }}</td>
                <td class="px-5 py-3">
                    <div class="font-medium text-coffee-text">
                        {{ $user->name }}
                        @if($user->id === auth()->id())
                            <span class="ml-1 text-xs bg-coffee-surface text-coffee-muted px-1.5 py-0.5 rounded">You</span>
                        @endif
                    </div>
                </td>
                <td class="px-5 py-3 text-coffee-muted">{{ $user->email }}</td>
                <td class="px-5 py-3 text-coffee-muted">{{ $user->created_at->format('d M Y') }}</td>
                <td class="px-5 py-3">
                    <span class="bg-coffee-surface text-coffee-text text-xs font-semibold px-2 py-1 rounded-full">{{ $user->orders_count }}</span>
                </td>
                <td class="px-5 py-3">
                    @if($user->id !== auth()->id())
                        <form method="POST" action="{{ route('admin.users.destroy', $user->id) }}"
                              onsubmit="return confirm('Delete {{ addslashes($user->name) }}?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-600 hover:text-red-800 text-xs font-medium">Delete</button>
                        </form>
                    @else
                        <span class="text-coffee-muted text-xs">—</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="px-5 py-10 text-center text-coffee-muted">No users found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@endsection
```

- [ ] **Step 4: Run tests**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=AdminPagesTest
```

Expected: 4 tests pass.

- [ ] **Step 5: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add app/Http/Controllers/Admin/UserController.php resources/views/admin/users/index.blade.php && git commit -m "feat: redesign admin users page with order count"
```

---

## Task 6: Admin Feedback Page

**Files:**
- Modify: `app/Http/Controllers/Admin/ContactFormController.php` — fix index, fix destroy, add markRead
- Modify: `routes/web.php` — add `contact_forms.markRead` route
- Replace: `resources/views/admin/contact_forms/index.blade.php`
- Modify: `tests/Feature/AdminPagesTest.php` — add feedback test

---

- [ ] **Step 1: Add feedback page test**

Append to `tests/Feature/AdminPagesTest.php`:

```php
it('admin feedback page loads', function () {
    $this->actingAs(adminUser())->get('/admin/contact_forms')->assertStatus(200);
});
```

Run:
```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=AdminPagesTest
```

- [ ] **Step 2: Fix AdminContactFormController**

Read `app/Http/Controllers/Admin/ContactFormController.php`. Replace the entire file:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactForm;
use Illuminate\Http\Request;

class ContactFormController extends Controller
{
    public function index()
    {
        $contactForms = ContactForm::latest()->get();
        return view('admin.contact_forms.index', compact('contactForms'));
    }

    public function destroy(ContactForm $contact_form)
    {
        $contact_form->delete();
        return redirect()->route('admin.contact_forms.index')->with('success', 'Feedback deleted.');
    }

    public function markRead(ContactForm $contact_form)
    {
        $contact_form->is_read = !$contact_form->is_read;
        $contact_form->save();
        return redirect()->back()->with('success', $contact_form->is_read ? 'Marked as read.' : 'Marked as unread.');
    }
}
```

- [ ] **Step 3: Add markRead route**

Open `routes/web.php`. Inside the admin prefix group, after the `contact_forms` resource route line, add:

```php
Route::post('contact_forms/{contact_form}/mark-read', [\App\Http\Controllers\Admin\ContactFormController::class, 'markRead'])
    ->name('contact_forms.markRead');
```

- [ ] **Step 4: Run tests — expect pass**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=AdminPagesTest
```

Expected: 5 tests pass.

- [ ] **Step 5: Replace contact_forms/index.blade.php**

Replace `resources/views/admin/contact_forms/index.blade.php`:

```html
@extends('admin.layouts.admin')

@section('title', 'Feedback')
@section('heading', 'Customer Feedback')

@section('content')

@if(session('success'))
    <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded text-sm">{{ session('success') }}</div>
@endif

@if($contactForms->isEmpty())
    <div class="bg-white rounded-xl shadow-sm p-12 text-center">
        <div class="text-5xl mb-3">💬</div>
        <p class="text-coffee-muted">No feedback yet.</p>
    </div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @foreach($contactForms as $form)
        <div class="bg-white rounded-xl shadow-sm p-5 {{ $form->is_read ? 'opacity-60' : 'border-l-4 border-coffee-primary' }}">
            <div class="flex items-start justify-between mb-3">
                <div>
                    <div class="font-semibold text-coffee-text">{{ $form->name }}</div>
                    <div class="text-coffee-muted text-xs">{{ $form->email }}</div>
                </div>
                <div class="flex items-center gap-2 ml-3">
                    <span class="text-xs text-coffee-muted">{{ $form->created_at->format('d M Y') }}</span>
                    @if($form->is_read)
                        <span class="text-xs bg-green-100 text-green-700 px-2 py-0.5 rounded-full">Read</span>
                    @else
                        <span class="text-xs bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full">Unread</span>
                    @endif
                </div>
            </div>

            <p class="text-coffee-text text-sm mb-4 leading-relaxed">{{ $form->message }}</p>

            <div class="flex items-center gap-3">
                <form method="POST" action="{{ route('admin.contact_forms.markRead', $form->id) }}">
                    @csrf
                    <button type="submit"
                            class="text-xs {{ $form->is_read ? 'text-coffee-muted hover:text-coffee-primary' : 'text-coffee-primary hover:text-coffee-accent' }} font-medium transition-colors">
                        {{ $form->is_read ? '↩ Mark Unread' : '✓ Mark as Read' }}
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.contact_forms.destroy', $form->id) }}"
                      onsubmit="return confirm('Delete this feedback?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-red-500 hover:text-red-700 text-xs font-medium transition-colors">Delete</button>
                </form>
            </div>
        </div>
        @endforeach
    </div>
@endif

@endsection
```

- [ ] **Step 6: Run all tests**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test
```

Expected:
- `AdminMiddlewareTest` — 3 pass
- `StockValidationTest` — 3 pass
- `CustomerPagesTest` — 9 pass
- `AdminPagesTest` — 5 pass

- [ ] **Step 7: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add app/Http/Controllers/Admin/ContactFormController.php routes/web.php resources/views/admin/contact_forms/index.blade.php tests/Feature/AdminPagesTest.php && git commit -m "feat: redesign admin feedback page with mark-as-read toggle"
```

---

## Final Check: Run All Tests

```
cd D:\Projects\WebAppProject\Beanie && php artisan test
```

Expected: 20 tests passing (3 + 3 + 9 + 5).

---

## Phase 3 Complete ✓

The admin panel now has:
- Professional sidebar with emoji icons, active states, and live badge counts
- Full analytics dashboard (revenue, orders today, low stock, unread feedback, chart, pending queue, top sellers)
- Products table with inline stock editor, low-stock highlight, styled create/edit forms
- Orders table with 4-tab filter, 4-state status dropdown, delete confirmation
- Users table with order count column
- Feedback cards with mark-as-read toggle and delete

**Next:** `docs/superpowers/plans/2026-05-15-phase4-features.md`

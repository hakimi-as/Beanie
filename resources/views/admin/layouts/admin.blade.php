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
            <span class="text-sm text-coffee-muted">{{ auth()->user()?->name }}</span>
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

    @stack('scripts')
</body>
</html>

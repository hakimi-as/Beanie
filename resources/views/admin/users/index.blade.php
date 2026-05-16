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

@if($users->hasPages())
    <div class="mt-4">
        {{ $users->links() }}
    </div>
@endif

@endsection

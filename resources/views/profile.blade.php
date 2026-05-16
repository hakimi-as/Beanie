@extends('layouts.customer')

@section('title', 'My Profile')

@section('content')
<div class="max-w-2xl mx-auto px-4 py-10">
    <h1 class="text-3xl font-bold font-serif text-coffee-text mb-6">My Profile</h1>

    <div class="bg-white rounded-2xl shadow-md p-6">
        <div class="mb-4">
            <label class="block text-sm text-coffee-muted mb-1">Name</label>
            <p class="text-coffee-text font-semibold">{{ $user->name }}</p>
        </div>
        <div class="mb-4">
            <label class="block text-sm text-coffee-muted mb-1">Email</label>
            <p class="text-coffee-text">{{ $user->email }}</p>
        </div>
        <div class="mt-6">
            <a href="{{ route('order.status') }}" class="text-coffee-primary hover:underline text-sm">View my orders →</a>
        </div>
    </div>
</div>
@endsection

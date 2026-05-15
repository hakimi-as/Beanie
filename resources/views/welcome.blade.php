@extends('layouts.customer')

@section('title', 'Welcome')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-16 text-center">
    <h1 class="text-4xl font-serif font-bold text-coffee-primary mb-4">Welcome to Beanie.</h1>
    <p class="text-coffee-accent text-lg italic mb-8">"Crafted with love, one cup at a time."</p>
    <a href="{{ route('menus') }}"
       class="bg-coffee-primary text-white px-8 py-3 rounded-full text-lg hover:bg-coffee-accent transition-colors inline-block">
        View Our Menu
    </a>
</div>
@endsection

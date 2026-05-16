@extends('layouts.customer')

@section('title', '404 — Page Not Found')

@section('content')
<div class="max-w-2xl mx-auto px-4 py-24 text-center">
    <div class="text-8xl mb-6">☕</div>
    <h1 class="text-4xl font-bold font-serif text-coffee-text mb-4">Lost in the coffee aisle</h1>
    <p class="text-coffee-muted text-lg mb-8">We couldn't find the page you were looking for. It may have moved or never existed.</p>
    <a href="{{ route('welcome') }}"
       class="inline-block bg-coffee-primary text-white px-8 py-3 rounded-full font-semibold hover:bg-coffee-accent transition-colors">
        Back to Home
    </a>
</div>
@endsection

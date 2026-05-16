@extends('layouts.customer')

@section('title', '500 — Server Error')

@section('content')
<div class="max-w-2xl mx-auto px-4 py-24 text-center">
    <div class="text-8xl mb-6">☕</div>
    <h1 class="text-4xl font-bold font-serif text-coffee-text mb-4">The espresso machine broke</h1>
    <p class="text-coffee-muted text-lg mb-8">Something went wrong on our end. Please try again, or <a href="{{ route('contact.form') }}" class="text-coffee-primary hover:underline">contact us</a> if the problem persists.</p>
    <a href="{{ route('welcome') }}"
       class="inline-block bg-coffee-primary text-white px-8 py-3 rounded-full font-semibold hover:bg-coffee-accent transition-colors">
        Back to Home
    </a>
</div>
@endsection

@extends('layouts.customer')

@section('title', 'Contact Us')

@section('content')

<div class="max-w-5xl mx-auto px-4 py-16">

    <div class="text-center mb-12">
        <h1 class="text-4xl font-bold font-serif text-coffee-text mb-3">Get In Touch</h1>
        <p class="text-coffee-muted text-lg max-w-xl mx-auto">
            Have a question, a special request, or just want to say hello? We'd love to hear from you.
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-12 items-start">

        {{-- Left: Info --}}
        <div class="space-y-8">
            <div class="space-y-5">
                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 rounded-full bg-coffee-surface flex items-center justify-center text-xl flex-shrink-0">📍</div>
                    <div>
                        <p class="font-semibold text-coffee-text">Location</p>
                        <p class="text-coffee-muted text-sm mt-0.5">123 Brew Street, Bangsar<br>Kuala Lumpur, 59100</p>
                    </div>
                </div>
                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 rounded-full bg-coffee-surface flex items-center justify-center text-xl flex-shrink-0">🕐</div>
                    <div>
                        <p class="font-semibold text-coffee-text">Opening Hours</p>
                        <p class="text-coffee-muted text-sm mt-0.5">Monday – Friday: 8am – 9pm<br>Weekends: 9am – 10pm</p>
                    </div>
                </div>
                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 rounded-full bg-coffee-surface flex items-center justify-center text-xl flex-shrink-0">📧</div>
                    <div>
                        <p class="font-semibold text-coffee-text">Email</p>
                        <p class="text-coffee-muted text-sm mt-0.5">hello@beanie.coffee</p>
                    </div>
                </div>
                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 rounded-full bg-coffee-surface flex items-center justify-center text-xl flex-shrink-0">📞</div>
                    <div>
                        <p class="font-semibold text-coffee-text">Phone</p>
                        <p class="text-coffee-muted text-sm mt-0.5">+60 12-345 6789</p>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl overflow-hidden h-48 relative"
                 style="background: linear-gradient(135deg, #7B3F00 0%, #A0522D 100%);">
                <div class="absolute inset-0 flex items-center justify-center">
                    <p class="text-white font-serif text-2xl italic px-8 text-center leading-relaxed">
                        "Every cup tells a story worth sharing."
                    </p>
                </div>
            </div>
        </div>

        {{-- Right: Form --}}
        <div class="bg-white rounded-2xl shadow-lg p-8">
            @if (session('status'))
                <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-6 flex items-center gap-2">
                    <span>✅</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('contact.submit') }}" class="space-y-5">
                @csrf

                <div>
                    <label class="block text-sm font-semibold text-coffee-text mb-1.5">Your Name</label>
                    <input type="text" name="name" value="{{ old('name') }}"
                           placeholder="E.g. Ahmad Zulaikha"
                           class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm text-coffee-text bg-coffee-bg focus:outline-none focus:border-coffee-primary transition-colors {{ $errors->has('name') ? 'border-red-400' : '' }}">
                    @error('name')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-coffee-text mb-1.5">Email Address</label>
                    <input type="email" name="email" value="{{ old('email') }}"
                           placeholder="you@example.com"
                           class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm text-coffee-text bg-coffee-bg focus:outline-none focus:border-coffee-primary transition-colors {{ $errors->has('email') ? 'border-red-400' : '' }}">
                    @error('email')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-coffee-text mb-1.5">Message</label>
                    <textarea name="message" rows="5"
                              placeholder="Tell us what's on your mind..."
                              class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm text-coffee-text bg-coffee-bg focus:outline-none focus:border-coffee-primary transition-colors resize-none {{ $errors->has('message') ? 'border-red-400' : '' }}">{{ old('message') }}</textarea>
                    @error('message')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                        class="w-full bg-coffee-primary text-white font-semibold py-3 rounded-xl hover:bg-coffee-accent transition-colors">
                    Send Message
                </button>
            </form>
        </div>

    </div>
</div>

@endsection

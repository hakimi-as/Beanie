<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — Beanie Coffee</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-coffee-bg min-h-screen flex items-center justify-center px-4 py-10">

    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <a href="{{ route('welcome') }}" class="text-4xl font-bold font-serif text-coffee-text">☕ Beanie.</a>
            <p class="text-coffee-muted mt-1 text-sm">Create your account to start ordering</p>
        </div>

        <div class="bg-white rounded-2xl shadow-lg p-8">
            @if ($errors->any())
                <div class="mb-4 text-sm text-red-700 bg-red-100 px-4 py-3 rounded-lg">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="name" class="block text-sm font-semibold text-coffee-text mb-1">Name</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" required autofocus
                           class="w-full border border-coffee-muted rounded-xl px-4 py-2.5 bg-coffee-bg text-coffee-text focus:outline-none focus:border-coffee-primary focus:ring-1 focus:ring-coffee-primary transition-colors">
                </div>

                <div>
                    <label for="email" class="block text-sm font-semibold text-coffee-text mb-1">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required
                           class="w-full border border-coffee-muted rounded-xl px-4 py-2.5 bg-coffee-bg text-coffee-text focus:outline-none focus:border-coffee-primary focus:ring-1 focus:ring-coffee-primary transition-colors">
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-coffee-text mb-1">Password</label>
                    <input type="password" name="password" id="password" required
                           class="w-full border border-coffee-muted rounded-xl px-4 py-2.5 bg-coffee-bg text-coffee-text focus:outline-none focus:border-coffee-primary focus:ring-1 focus:ring-coffee-primary transition-colors">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-coffee-text mb-1">Confirm Password</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required
                           class="w-full border border-coffee-muted rounded-xl px-4 py-2.5 bg-coffee-bg text-coffee-text focus:outline-none focus:border-coffee-primary focus:ring-1 focus:ring-coffee-primary transition-colors">
                </div>

                <button type="submit"
                        class="w-full bg-coffee-primary text-white py-3 rounded-xl font-semibold hover:bg-coffee-accent transition-colors">
                    Create Account
                </button>

                <p class="text-center text-sm text-coffee-muted">
                    Already have an account?
                    <a href="{{ route('login') }}" class="text-coffee-primary font-medium hover:text-coffee-accent transition-colors">Sign in</a>
                </p>
            </form>
        </div>
    </div>

</body>
</html>

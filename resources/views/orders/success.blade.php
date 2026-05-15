<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed — Beanie</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="w-full max-w-md p-8 bg-white rounded-xl shadow-lg text-center">
        <div class="text-6xl mb-4">☕</div>
        <h1 class="text-2xl font-bold text-gray-800 mb-2">Order Confirmed!</h1>
        <p class="text-gray-600 mb-6">Thank you for your order. We'll have it ready for you shortly.</p>

        <div class="flex flex-col gap-3">
            <a href="{{ route('order.status') }}"
               class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700">
                View My Orders
            </a>
            <a href="{{ route('menus') }}"
               class="bg-gray-200 text-gray-700 px-6 py-2 rounded-md hover:bg-gray-300">
                Back to Menu
            </a>
        </div>
    </div>
</body>
</html>

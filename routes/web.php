<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactFormController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\ContactFormController as AdminContactFormController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/', function () {
    $featured = \App\Models\Product::where('quantity', '>', 0)->take(3)->get();
    $special  = \App\Models\Product::where('is_special', true)->first();
    return view('welcome', compact('featured', 'special'))->with('message', session('message'));
})->name('welcome');
Route::get('/menus', [MenuController::class, 'menus'])->name('menus');
Route::get('/contact', [ContactFormController::class, 'showForm'])->name('contact.form');
Route::post('/contact', [ContactFormController::class, 'submitForm'])->name('contact.submit');

// Dashboard — redirect based on role
Route::get('/dashboard', function () {
    return auth()->user()?->is_admin
        ? redirect('/admin')
        : redirect('/');
})->middleware('auth')->name('dashboard');

// Authenticated customer routes
Route::middleware('auth')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::patch('/profile', [ProfileController::class, 'update']);
    Route::delete('/profile', [ProfileController::class, 'destroy']);
    Route::post('/orders', [OrderController::class, 'store'])->name('order.store');
    Route::get('/order/status', [OrderController::class, 'status'])->name('order.status');
    Route::get('/order/unsuccessful', fn() => view('unsuccessful'))->name('order.unsuccessful');
    Route::get('/order/success', fn() => view('orders.success'))->name('order.success');
});

// Admin routes — all require auth + admin middleware
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('products', ProductController::class);
    Route::put('products/{id}/updateQuantity', [ProductController::class, 'updateQuantity'])
        ->name('products.updateQuantity');
    Route::post('products/{id}/toggle-special', [ProductController::class, 'toggleSpecial'])
        ->name('products.toggleSpecial');

    Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::put('orders/{orderId}/status', [AdminOrderController::class, 'updateStatus'])
        ->name('orders.updateStatus');
    Route::delete('orders/{order}', [AdminOrderController::class, 'destroy'])
        ->name('orders.destroy');

    Route::resource('users', UserController::class)->only(['index', 'destroy']);

    Route::resource('contact_forms', AdminContactFormController::class)
        ->only(['index', 'destroy']);
    Route::post('contact_forms/{contact_form}/mark-read', [AdminContactFormController::class, 'markRead'])
        ->name('contact_forms.markRead');
});

require __DIR__.'/auth.php';

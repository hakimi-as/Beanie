# Beanie Phase 1 — Foundation Fixes Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Fix every broken or missing piece in the existing app — middleware, routes, profile, stock check, desc/description mismatch, order success view — without any visual changes.

**Architecture:** Pure backend fixes. No new packages. Each task is independently testable. TDD where behaviour can be asserted; direct implementation where it's a structural fix (routes, views).

**Tech Stack:** Laravel 12, Pest (testing), SQLite (dev DB), Tailwind CSS (unchanged in this phase).

---

## File Map

| Action | File | Purpose |
|--------|------|---------|
| Create | `database/migrations/2026_05_15_000001_add_is_admin_to_users_table.php` | Add `is_admin` boolean to users |
| Create | `app/Http/Middleware/AdminMiddleware.php` | Guard admin routes |
| Modify | `bootstrap/app.php` | Register `admin` middleware alias |
| Modify | `database/seeders/AdminUserSeeder.php` | Set `is_admin = true` on admin user |
| Modify | `database/seeders/DatabaseSeeder.php` | Call AdminUserSeeder |
| Modify | `app/Models/User.php` | Add `is_admin` to `$fillable` |
| Modify | `database/factories/UserFactory.php` | Add `is_admin: false` default |
| Create | `database/factories/ProductFactory.php` | Factory for test products |
| Modify | `routes/web.php` | Deduplicate + fix all admin/auth routes |
| Modify | `app/Http/Controllers/OrderController.php` | Add stock validation before order creation |
| Modify | `app/Http/Controllers/admin/ProductController.php` | Fix `description` → `desc` |
| Modify | `resources/views/admin/products/create.blade.php` | Rename `description` field → `desc` |
| Modify | `resources/views/admin/products/edit.blade.php` | Rename `description` field → `desc` |
| Create | `resources/views/orders/success.blade.php` | Order confirmation view |
| Create | `tests/Feature/AdminMiddlewareTest.php` | Tests for admin guard |
| Create | `tests/Feature/StockValidationTest.php` | Tests for stock check on order |
| Create | `.gitignore` | Exclude sensitive/generated files |

---

## Task 1: `is_admin` Migration + Admin Middleware

### Files
- Create: `database/migrations/2026_05_15_000001_add_is_admin_to_users_table.php`
- Create: `app/Http/Middleware/AdminMiddleware.php`
- Modify: `bootstrap/app.php`
- Modify: `app/Models/User.php`
- Create: `tests/Feature/AdminMiddlewareTest.php`

---

- [ ] **Step 1: Write the failing AdminMiddleware tests**

Create `tests/Feature/AdminMiddlewareTest.php`:

```php
<?php

use App\Models\User;

it('redirects unauthenticated requests to login', function () {
    $this->get('/admin')->assertRedirect('/login');
});

it('redirects authenticated non-admin users to welcome', function () {
    $user = User::factory()->create(['is_admin' => false]);
    $this->actingAs($user)->get('/admin')->assertRedirect('/welcome');
});

it('allows admin users to access the dashboard', function () {
    $user = User::factory()->create(['is_admin' => true]);
    $this->actingAs($user)->get('/admin')->assertStatus(200);
});
```

- [ ] **Step 2: Run the tests — expect failures**

```bash
php artisan test --filter=AdminMiddlewareTest
```

Expected: 3 failures — `is_admin` column does not exist, `AdminMiddleware` does not exist.

- [ ] **Step 3: Create the `is_admin` migration**

Create `database/migrations/2026_05_15_000001_add_is_admin_to_users_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }
};
```

- [ ] **Step 4: Add `is_admin` to the User model `$fillable`**

Open `app/Models/User.php` and update `$fillable`:

```php
protected $fillable = [
    'name',
    'email',
    'password',
    'is_admin',
];
```

Also add `is_admin` to the `casts()` return array:

```php
protected function casts(): array
{
    return [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_admin' => 'boolean',
    ];
}
```

- [ ] **Step 5: Update `UserFactory` to include `is_admin`**

Open `database/factories/UserFactory.php`. Find the `definition()` method and add `is_admin`:

```php
public function definition(): array
{
    return [
        'name' => fake()->name(),
        'email' => fake()->unique()->safeEmail(),
        'email_verified_at' => now(),
        'password' => static::$password ??= Hash::make('password'),
        'remember_token' => Str::random(10),
        'is_admin' => false,
    ];
}
```

- [ ] **Step 6: Create `AdminMiddleware`**

Create `app/Http/Middleware/AdminMiddleware.php`:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        if (!auth()->user()->is_admin) {
            return redirect()->route('welcome')->with('error', 'Access denied.');
        }

        return $next($request);
    }
}
```

- [ ] **Step 7: Register the middleware alias in `bootstrap/app.php`**

Replace the empty `withMiddleware` block:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'admin' => \App\Http\Middleware\AdminMiddleware::class,
    ]);
})
```

- [ ] **Step 8: Run migration**

```bash
php artisan migrate
```

Expected: `Migrating: 2026_05_15_000001_add_is_admin_to_users_table` → success.

- [ ] **Step 9: Run the tests — expect pass**

```bash
php artisan test --filter=AdminMiddlewareTest
```

Expected: 3 tests pass.

- [ ] **Step 10: Commit**

```bash
git add database/migrations/2026_05_15_000001_add_is_admin_to_users_table.php app/Http/Middleware/AdminMiddleware.php bootstrap/app.php app/Models/User.php database/factories/UserFactory.php tests/Feature/AdminMiddlewareTest.php
git commit -m "feat: add is_admin column and AdminMiddleware"
```

---

## Task 2: Update Seeders for Admin User

### Files
- Modify: `database/seeders/AdminUserSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`

---

- [ ] **Step 1: Update `AdminUserSeeder` to set `is_admin = true`**

Replace the entire content of `database/seeders/AdminUserSeeder.php`:

```php
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('password123'),
                'is_admin' => true,
            ]
        );
    }
}
```

- [ ] **Step 2: Call `AdminUserSeeder` from `DatabaseSeeder`**

Replace the content of `database/seeders/DatabaseSeeder.php`:

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            ProductSeeder::class,
        ]);
    }
}
```

- [ ] **Step 3: Re-seed the database**

```bash
php artisan db:seed
```

Expected: Admin user created/updated with `is_admin = true`, 15 products seeded.

- [ ] **Step 4: Verify admin user has `is_admin = true`**

```bash
php artisan tinker --execute="echo App\Models\User::where('email','admin@example.com')->value('is_admin') ? 'is_admin=1' : 'is_admin=0';"
```

Expected output: `is_admin=1`

- [ ] **Step 5: Commit**

```bash
git add database/seeders/AdminUserSeeder.php database/seeders/DatabaseSeeder.php
git commit -m "feat: seed admin user with is_admin flag"
```

---

## Task 3: Route Cleanup

### Files
- Modify: `routes/web.php`

---

> The current `web.php` has 3 overlapping `admin` prefix groups (one without auth middleware), duplicate order routes, a broken `/order-status` route outside auth, and the profile page using `session()` instead of `auth()`. This task replaces the entire file with a clean version.

- [ ] **Step 1: Replace `routes/web.php` entirely**

```php
<?php

use App\Http\Controllers\ContactFormController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\Admin\ContactFormController as AdminContactFormController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/', fn() => view('welcome')->with('message', session('message')))->name('welcome');
Route::get('/menus', [MenuController::class, 'menus'])->name('menus');
Route::get('/contact', [ContactFormController::class, 'showForm'])->name('contact.form');
Route::post('/contact', [ContactFormController::class, 'submitForm'])->name('contact.submit');
Route::get('/register', fn() => view('register'));
Route::post('/logout', function () {
    Auth::logout();
    return redirect()->route('login');
})->name('logout');

// Authenticated customer routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', fn() => view('profile', ['user' => auth()->user()]))->name('profile');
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

    Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::put('orders/{orderId}/status', [AdminOrderController::class, 'updateStatus'])
        ->name('orders.updateStatus');
    Route::delete('orders/{order}', [AdminOrderController::class, 'destroy'])
        ->name('orders.destroy');

    Route::resource('users', UserController::class)->only(['index', 'destroy']);

    Route::resource('contact_forms', AdminContactFormController::class)
        ->only(['index', 'show', 'destroy']);
});

require __DIR__.'/auth.php';
```

- [ ] **Step 2: Verify the app boots without errors**

```bash
php artisan route:list --path=admin
```

Expected: Clean list of admin routes, all with `auth,admin` middleware. No duplicate entries.

- [ ] **Step 3: Check for any remaining broken route references**

```bash
php artisan route:list 2>&1 | findstr /i "error"
```

Expected: No errors.

- [ ] **Step 4: Commit**

```bash
git add routes/web.php
git commit -m "fix: deduplicate admin routes, fix profile auth, add order.success route"
```

---

## Task 4: Fix `desc` vs `description` Mismatch

### Files
- Modify: `app/Http/Controllers/admin/ProductController.php`
- Modify: `resources/views/admin/products/create.blade.php`
- Modify: `resources/views/admin/products/edit.blade.php`

---

> The DB column is `desc`, the model `$fillable` uses `desc`, but the form fields and controller validation both use `description`. Products created through the admin UI save `null` for the description.

- [ ] **Step 1: Fix `ProductController@store` and `@update`**

Open `app/Http/Controllers/admin/ProductController.php`. Replace the `store` method:

```php
public function store(Request $request)
{
    $request->validate([
        'name' => 'required|string',
        'desc' => 'nullable|string',
        'price' => 'required|numeric',
        'img' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
    ]);

    $data = $request->only('name', 'desc', 'price');

    if ($request->hasFile('img')) {
        $data['img'] = $request->file('img')->store('products', 'public');
    }

    Product::create($data);

    return redirect()->route('admin.products.index')->with('success', 'Product added successfully!');
}
```

Replace the `update` method:

```php
public function update(Request $request, $id)
{
    $request->validate([
        'name' => 'required|string',
        'desc' => 'nullable|string',
        'price' => 'required|numeric',
        'img' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
    ]);

    $product = Product::findOrFail($id);
    $data = $request->only('name', 'desc', 'price');

    if ($request->hasFile('img')) {
        $data['img'] = $request->file('img')->store('products', 'public');
    }

    $product->update($data);

    return redirect()->route('admin.products.index')->with('success', 'Product updated!');
}
```

- [ ] **Step 2: Fix the create view**

Open `resources/views/admin/products/create.blade.php`. Replace the description `<div>`:

```html
<div class="mb-4">
    <label for="desc" class="block font-semibold mb-1">Description</label>
    <textarea name="desc" id="desc" class="w-full border p-2 rounded" rows="4"></textarea>
</div>
```

- [ ] **Step 3: Fix the edit view**

Open `resources/views/admin/products/edit.blade.php`. Replace the description `<div>`:

```html
<div class="mb-4">
    <label for="desc" class="block font-semibold mb-1">Description</label>
    <textarea name="desc" id="desc" class="w-full border p-2 rounded" rows="4">{{ old('desc', $product->desc) }}</textarea>
</div>
```

- [ ] **Step 4: Manually verify the fix**

Start the dev server (`php artisan serve`), log in as admin, go to `/admin/products/create`, fill in a description, submit. Check the product was saved with the description visible on the products list.

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/admin/ProductController.php resources/views/admin/products/create.blade.php resources/views/admin/products/edit.blade.php
git commit -m "fix: use desc field name consistently in product forms and controller"
```

---

## Task 5: Stock Validation on Order

### Files
- Create: `database/factories/ProductFactory.php`
- Modify: `app/Http/Controllers/OrderController.php`
- Create: `tests/Feature/StockValidationTest.php`

---

- [ ] **Step 1: Create `ProductFactory`**

Create `database/factories/ProductFactory.php`:

```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'desc' => fake()->sentence(),
            'price' => fake()->randomFloat(2, 5, 20),
            'quantity' => 20,
            'img' => null,
        ];
    }
}
```

Also add `HasFactory` to the `Product` model. Open `app/Models/Product.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'desc', 'price', 'img', 'quantity'];
}
```

- [ ] **Step 2: Write the failing stock validation tests**

Create `tests/Feature/StockValidationTest.php`:

```php
<?php

use App\Models\Product;
use App\Models\User;

it('rejects an order when a product has zero stock', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['quantity' => 0, 'price' => 8.50]);

    $this->actingAs($user)
        ->post('/orders', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'cart' => json_encode([$product->id => 1]),
            'payment_method' => 'cod',
        ])
        ->assertSessionHasErrors('stock');
});

it('rejects an order when requested quantity exceeds stock', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['quantity' => 2, 'price' => 8.50]);

    $this->actingAs($user)
        ->post('/orders', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'cart' => json_encode([$product->id => 5]),
            'payment_method' => 'cod',
        ])
        ->assertSessionHasErrors('stock');
});

it('accepts an order when stock is sufficient', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['quantity' => 10, 'price' => 8.50]);

    $this->actingAs($user)
        ->post('/orders', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'cart' => json_encode([$product->id => 2]),
            'payment_method' => 'cod',
        ])
        ->assertRedirect(route('order.success'));

    expect($product->fresh()->quantity)->toBe(8);
});
```

- [ ] **Step 3: Run tests — expect failures**

```bash
php artisan test --filter=StockValidationTest
```

Expected: All 3 fail — no stock validation in `OrderController` yet.

- [ ] **Step 4: Add stock validation to `OrderController@store`**

Open `app/Http/Controllers/OrderController.php`. Replace the `store` method with:

```php
public function store(Request $request)
{
    if (!auth()->check()) {
        return redirect()->route('login')->with('error', 'You need to login to place an order');
    }

    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email',
        'cart' => 'required',
        'payment_method' => 'required|string',
    ]);

    $cart = json_decode($validated['cart'], true);
    if (!$cart || count($cart) === 0) {
        return redirect()->back()->with('error', 'Cart is empty or invalid');
    }

    // Stock check — validate before touching any data
    foreach ($cart as $productId => $quantity) {
        $product = Product::find($productId);
        if (!$product || $product->quantity < $quantity) {
            $productName = $product ? $product->name : "Product #{$productId}";
            return redirect()->back()->withErrors([
                'stock' => "Sorry, '{$productName}' does not have enough stock for your order.",
            ]);
        }
    }

    $paymentSuccess = $this->processPayment($validated['payment_method']);
    if (!$paymentSuccess) {
        return redirect()->route('order.unsuccessful');
    }

    try {
        $total = 0;
        $itemsData = [];

        foreach ($cart as $productId => $quantity) {
            $product = Product::find($productId);
            if (!$product) continue;

            $total += $product->price * $quantity;
            $itemsData[] = [
                'product_id' => $productId,
                'product_name' => $product->name,
                'price' => $product->price,
                'quantity' => $quantity,
            ];
            $product->decrement('quantity', $quantity);
        }

        if (count($itemsData) === 0) {
            return redirect()->back()->with('error', 'No valid products found in cart');
        }

        $order = Order::create([
            'user_id' => auth()->id(),
            'customer_name' => $validated['name'],
            'customer_email' => $validated['email'],
            'total' => $total,
            'payment_method' => $validated['payment_method'],
        ]);

        foreach ($itemsData as $item) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item['product_id'],
                'product_name' => $item['product_name'],
                'price' => $item['price'],
                'quantity' => $item['quantity'],
            ]);
        }

        return redirect()->route('order.success');

    } catch (\Exception $e) {
        Log::error('Order creation failed: ' . $e->getMessage());
        return redirect()->back()->with('error', 'Order failed to save');
    }
}
```

- [ ] **Step 5: Run the tests — expect pass**

```bash
php artisan test --filter=StockValidationTest
```

Expected: 3 tests pass.

- [ ] **Step 6: Commit**

```bash
git add database/factories/ProductFactory.php app/Models/Product.php app/Http/Controllers/OrderController.php tests/Feature/StockValidationTest.php
git commit -m "feat: add stock validation before order creation"
```

---

## Task 6: Order Success View

### Files
- Create: `resources/views/orders/success.blade.php`

---

> The `order.success` route is already wired in Task 3. This task creates the view so it doesn't 404.

- [ ] **Step 1: Create the directory and view**

Create `resources/views/orders/success.blade.php`:

```html
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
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
```

- [ ] **Step 2: Verify the page renders**

```bash
php artisan serve
```

Visit `http://localhost:8000/order/success` while logged in. Expect: the confirmation page renders without errors.

- [ ] **Step 3: Commit**

```bash
git add resources/views/orders/success.blade.php
git commit -m "feat: add order success confirmation view"
```

---

## Task 7: Git Initialisation + `.gitignore`

### Files
- Create: `.gitignore`

---

- [ ] **Step 1: Create `.gitignore`**

Create `.gitignore` at the project root:

```
# Laravel
/vendor/
/node_modules/
/public/build/
/public/hot/
/public/storage
/storage/*.key
/storage/app/
/storage/framework/
/storage/logs/
.env
.env.backup
.env.production
.phpunit.result.cache

# Database
/database/database.sqlite
/database/database.sqlite-journal

# IDE
.idea/
.vscode/
*.swp
*.swo

# OS
.DS_Store
Thumbs.db

# Superpowers brainstorm files
/.superpowers/

# Dependencies lock (keep composer.lock, discard node lock optionally)
/package-lock.json
```

- [ ] **Step 2: Initialise the git repository**

```bash
git init
git add .
```

- [ ] **Step 3: Make the initial commit**

```bash
git commit -m "chore: initial commit — Phase 1 foundation fixes complete

- Add is_admin column and AdminMiddleware
- Seed admin user with is_admin=true
- Deduplicate and fix admin routes
- Fix desc/description field mismatch in product forms
- Add stock validation before order creation
- Add order success view
- Add ProductFactory for tests"
```

- [ ] **Step 4: Verify git log**

```bash
git log --oneline
```

Expected: Multiple commits from Tasks 1–6, plus this initial commit squashing Phase 1.

---

## Final Check: Run All Phase 1 Tests

- [ ] **Run the full test suite**

```bash
php artisan test
```

Expected output includes:
- `AdminMiddlewareTest` — 3 passing
- `StockValidationTest` — 3 passing
- Any pre-existing tests — passing

If any test fails, do not proceed to Phase 2. Investigate the failure before continuing.

---

## Phase 1 Complete ✓

All bugs are fixed. The app now has:
- Proper `admin` middleware protecting all `/admin` routes
- Clean, deduplicated route file with all auth guards in place
- Profile page using `auth()->user()` instead of session
- `order.success` route and view working
- Product forms saving `desc` correctly
- Orders rejected if stock is insufficient
- Git repository initialised

**Next:** `docs/superpowers/plans/2026-05-15-phase2-customer-ui.md`

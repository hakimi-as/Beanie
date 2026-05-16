# Beanie Phase 5 — Production Hardening Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Harden the Beanie app with form request classes, admin pagination, custom error pages, image URL normalisation, and a comprehensive feature test suite.

**Architecture:** Validation moves from inline `$request->validate()` into dedicated Form Request classes. Admin list controllers switch from `->all()` / `->get()` to `->paginate(15)` with DB-level filtering on orders. A `imgUrl()` accessor on the Product model centralises image URL logic. Four new Pest test files cover the menu, order placement, admin actions, and auth flows.

**Tech Stack:** Laravel 12, Blade, Tailwind CSS, Pest.

---

## Known State Going In (Phases 1–4 Complete)

- 27 feature tests passing (44 assertions) across `AdminMiddlewareTest`, `AdminPagesTest`, `CustomerPagesTest`, `StockValidationTest`, `Phase4Test`
- All admin list controllers fetch with `->all()` / `->get()` — no pagination
- `AdminOrderController::index()` passes a Collection; the Blade view filters it client-side via PHP
- Validation is inline in `ProductController::store()`, `ProductController::update()`, `OrderController::store()`
- No `resources/views/errors/` directory
- No `.env.example` file
- Product images: seeded products use `images/xxx.jpg` (in `public/images/`); uploaded products use `products/xxx.jpg` (in `storage/app/public/products/`). Admin edit shows `Current: {{ $product->img }}` as plain text — no `<img>` tag.

---

## File Map

| Action | File | Purpose |
|--------|------|---------|
| Create | `app/Http/Requests/StoreProductRequest.php` | Validation for product create |
| Create | `app/Http/Requests/UpdateProductRequest.php` | Validation for product edit |
| Create | `app/Http/Requests/StoreOrderRequest.php` | Validation for order placement |
| Modify | `app/Http/Controllers/Admin/ProductController.php` | Use form requests, paginate index |
| Modify | `app/Http/Controllers/OrderController.php` | Use form request |
| Modify | `app/Http/Controllers/Admin/OrderController.php` | DB filter + paginate |
| Modify | `app/Http/Controllers/Admin/UserController.php` | Paginate |
| Modify | `resources/views/admin/orders/index.blade.php` | Remove PHP filter, add paginator links |
| Modify | `resources/views/admin/products/index.blade.php` | Add paginator links, fix total count |
| Modify | `resources/views/admin/users/index.blade.php` | Add paginator links |
| Modify | `app/Providers/AppServiceProvider.php` | Register Tailwind pagination view |
| Create | `resources/views/errors/404.blade.php` | Custom 404 page |
| Create | `resources/views/errors/500.blade.php` | Custom 500 page |
| Modify | `app/Models/Product.php` | Add `imgUrl()` accessor |
| Modify | `resources/views/admin/products/edit.blade.php` | Show image preview |
| Create | `.env.example` | Document all env keys |
| Create | `tests/Feature/MenuTest.php` | Menu feature tests |
| Create | `tests/Feature/OrderTest.php` | Order placement + stock tests |
| Create | `tests/Feature/AdminTest.php` | Admin action tests |
| Create | `tests/Feature/AuthTest.php` | Auth flow tests |

---

## Task 1: Form Request Classes

**Files:**
- Create: `app/Http/Requests/StoreProductRequest.php`
- Create: `app/Http/Requests/UpdateProductRequest.php`
- Create: `app/Http/Requests/StoreOrderRequest.php`
- Modify: `app/Http/Controllers/Admin/ProductController.php`
- Modify: `app/Http/Controllers/OrderController.php`

---

- [ ] **Step 1: Write failing validation tests**

Create `tests/Feature/Phase5Test.php`:

```php
<?php

use App\Models\Product;
use App\Models\User;

it('product store rejects missing name', function () {
    $this->actingAs(adminUser())
        ->post(route('admin.products.store'), [
            'desc'     => 'A drink',
            'price'    => 8.00,
            'quantity' => 10,
            'category' => 'hot',
        ])
        ->assertSessionHasErrors('name');
});

it('product store rejects invalid category', function () {
    $this->actingAs(adminUser())
        ->post(route('admin.products.store'), [
            'name'     => 'Test Drink',
            'price'    => 8.00,
            'quantity' => 10,
            'category' => 'invalid_category',
        ])
        ->assertSessionHasErrors('category');
});

it('order store rejects missing cart', function () {
    $user = User::factory()->create();
    $this->actingAs($user)
        ->post('/orders', [
            'name'           => $user->name,
            'email'          => $user->email,
            'payment_method' => 'cod',
        ])
        ->assertSessionHasErrors('cart');
});
```

Run — expect PASS (inline validation already enforces these; tests verify the rules survive the refactor):

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=Phase5Test
```

Expected: 3 tests pass. These tests lock in the validation contract before we swap the implementation.

- [ ] **Step 2: Create StoreProductRequest**

Create `app/Http/Requests/StoreProductRequest.php`:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => 'required|string',
            'desc'     => 'nullable|string',
            'price'    => 'required|numeric',
            'quantity' => 'required|integer|min:0',
            'category' => 'required|in:hot,cold,special',
            'img'      => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ];
    }
}
```

- [ ] **Step 3: Create UpdateProductRequest**

Create `app/Http/Requests/UpdateProductRequest.php`:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => 'required|string',
            'desc'     => 'nullable|string',
            'price'    => 'required|numeric',
            'quantity' => 'required|integer|min:0',
            'category' => 'required|in:hot,cold,special',
            'img'      => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ];
    }
}
```

- [ ] **Step 4: Create StoreOrderRequest**

Create `app/Http/Requests/StoreOrderRequest.php`:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'           => 'required|string|max:255',
            'email'          => 'required|email',
            'cart'           => 'required',
            'payment_method' => 'required|string',
        ];
    }
}
```

- [ ] **Step 5: Update ProductController to use form requests**

Read `app/Http/Controllers/Admin/ProductController.php`. Replace the top of the file and both methods:

Add imports after the existing `use` statements:

```php
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
```

Replace `store(Request $request)` signature and inline validate:

```php
public function store(StoreProductRequest $request)
{
    $data = $request->only('name', 'desc', 'price', 'quantity', 'category');

    if ($request->hasFile('img')) {
        $data['img'] = $request->file('img')->store('products', 'public');
    }

    Product::create($data);

    return redirect()->route('admin.products.index')->with('success', 'Product added successfully!');
}
```

Replace `update(Request $request, $id)` signature and inline validate:

```php
public function update(UpdateProductRequest $request, $id)
{
    $product = Product::findOrFail($id);
    $data = $request->only('name', 'desc', 'price', 'quantity', 'category');

    if ($request->hasFile('img') && $product->img) {
        Storage::disk('public')->delete($product->img);
    }

    if ($request->hasFile('img')) {
        $data['img'] = $request->file('img')->store('products', 'public');
    }

    $product->update($data);

    return redirect()->route('admin.products.index')->with('success', 'Product updated!');
}
```

Also remove the now-unused `use Illuminate\Http\Request;` import only if it's not used by other methods (`updateQuantity` still uses `Request`). Keep it.

- [ ] **Step 6: Update OrderController to use form request**

Read `app/Http/Controllers/OrderController.php`. Add import:

```php
use App\Http\Requests\StoreOrderRequest;
```

Replace `store(Request $request)` signature:

```php
public function store(StoreOrderRequest $request)
```

Remove the inline `$request->validate([...])` block (lines 23-28 in the current file). The `$validated` variable still needs to exist — replace it with:

```php
$validated = $request->validated();
```

So the start of `store()` becomes:

```php
public function store(StoreOrderRequest $request)
{
    if (!auth()->check()) {
        return redirect()->route('login')->with('error', 'You need to login to place an order');
    }

    $validated = $request->validated();

    Log::info('Order store request data:', $validated);

    $cartJson = $validated['cart'];
    // ... rest unchanged
```

Keep `use Illuminate\Http\Request;` in the imports — it's no longer used in `store()` but removing it is a separate cleanup. Actually, since `Request` is no longer used in the file after this change, remove it:

Remove `use Illuminate\Http\Request;` from the imports.

- [ ] **Step 7: Run all tests**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="AdminMiddlewareTest|StockValidationTest|CustomerPagesTest|AdminPagesTest|Phase4Test|Phase5Test"
```

Expected: 30 tests passing (27 original + 3 new Phase5 tests).

- [ ] **Step 8: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add app/Http/Requests/StoreProductRequest.php app/Http/Requests/UpdateProductRequest.php app/Http/Requests/StoreOrderRequest.php app/Http/Controllers/Admin/ProductController.php app/Http/Controllers/OrderController.php tests/Feature/Phase5Test.php && git commit -m "refactor: extract form request classes for product and order validation"
```

---

## Task 2: Pagination

**Files:**
- Modify: `app/Http/Controllers/Admin/OrderController.php`
- Modify: `app/Http/Controllers/Admin/ProductController.php`
- Modify: `app/Http/Controllers/Admin/UserController.php`
- Modify: `resources/views/admin/orders/index.blade.php`
- Modify: `resources/views/admin/products/index.blade.php`
- Modify: `resources/views/admin/users/index.blade.php`
- Modify: `app/Providers/AppServiceProvider.php`

---

- [ ] **Step 1: Write a failing pagination test**

Append to `tests/Feature/Phase5Test.php`:

```php
it('admin products index shows pagination when there are more than 15 products', function () {
    Product::factory()->count(16)->create();

    $this->actingAs(adminUser())
        ->get(route('admin.products.index'))
        ->assertStatus(200)
        ->assertSee('pagination');
});
```

Run — expect FAIL (no pagination yet):

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="Phase5Test::admin_products_index_shows_pagination"
```

Expected: FAIL — "pagination" string not found in page.

- [ ] **Step 2: Register Tailwind pagination in AppServiceProvider**

Read `app/Providers/AppServiceProvider.php`. Add to the `boot()` method, before the existing view composer:

```php
\Illuminate\Pagination\Paginator::useBootstrapFive();
```

Wait — we're using Tailwind, not Bootstrap. Use:

```php
\Illuminate\Pagination\Paginator::useTailwind();
```

The full `boot()` method becomes:

```php
public function boot(): void
{
    \Illuminate\Pagination\Paginator::useTailwind();

    \Illuminate\Support\Facades\View::composer('admin.layouts.admin', function ($view) {
        $view->with([
            'pendingCount' => \App\Models\Order::where('status', 'pending')->count(),
            'unreadCount'  => \App\Models\ContactForm::where('is_read', false)->count(),
        ]);
    });
}
```

- [ ] **Step 3: Update AdminProductController::index() to paginate**

Read `app/Http/Controllers/Admin/ProductController.php`. Replace:

```php
public function index()
{
    $products = Product::all();
    return view('admin.products.index', compact('products'));
}
```

With:

```php
public function index()
{
    $products = Product::latest()->paginate(15);
    return view('admin.products.index', compact('products'));
}
```

- [ ] **Step 4: Update products/index.blade.php**

Read `resources/views/admin/products/index.blade.php`.

Change the count line from:
```html
<p class="text-coffee-muted text-sm">{{ $products->count() }} products total</p>
```
To:
```html
<p class="text-coffee-muted text-sm">{{ $products->total() }} products total</p>
```

After the closing `</div>` of the `bg-white rounded-xl` table wrapper, add pagination links:

```html
@if($products->hasPages())
    <div class="mt-4">
        {{ $products->links() }}
    </div>
@endif
```

- [ ] **Step 5: Run pagination test — expect it to pass now**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="Phase5Test::admin_products_index_shows_pagination"
```

Expected: PASS.

- [ ] **Step 6: Update AdminUserController::index() to paginate**

Read `app/Http/Controllers/Admin/UserController.php`. Replace:

```php
$users = \App\Models\User::withCount('orders')->latest()->get();
```

With:

```php
$users = \App\Models\User::withCount('orders')->latest()->paginate(15);
```

- [ ] **Step 7: Update users/index.blade.php**

Read `resources/views/admin/users/index.blade.php`. After the closing `</div>` of the `bg-white rounded-xl` table wrapper, add:

```html
@if($users->hasPages())
    <div class="mt-4">
        {{ $users->links() }}
    </div>
@endif
```

- [ ] **Step 8: Update AdminOrderController::index() to filter in DB and paginate**

Read `app/Http/Controllers/Admin/OrderController.php`. Replace the `index()` method:

```php
public function index(\Illuminate\Http\Request $request)
{
    $status = $request->query('status', 'all');

    $query = Order::with(['user', 'orderItems'])->latest();
    if ($status !== 'all') {
        $query->where('status', $status);
    }
    $orders = $query->paginate(15)->withQueryString();

    $counts = [
        'all'        => Order::count(),
        'pending'    => Order::where('status', 'pending')->count(),
        'processing' => Order::where('status', 'processing')->count(),
        'completed'  => Order::where('status', 'completed')->count(),
        'cancelled'  => Order::where('status', 'cancelled')->count(),
    ];

    return view('admin.orders.index', compact('orders', 'counts', 'status'));
}
```

Add `use Illuminate\Http\Request;` to the imports at the top of the file.

- [ ] **Step 9: Update orders/index.blade.php**

Read `resources/views/admin/orders/index.blade.php`. This view currently has a `@php` block that computes `$filter`, `$counts`, and `$filtered` from the collection. Replace the entire `@php` block at the top:

**Remove** this block (lines 8–19 in the current file):

```php
@php
    $filter = request('status', 'all');
    $statuses = ['all', 'pending', 'processing', 'completed', 'cancelled'];
    $counts = [
        'all'        => $orders->count(),
        'pending'    => $orders->where('status', 'pending')->count(),
        'processing' => $orders->where('status', 'processing')->count(),
        'completed'  => $orders->where('status', 'completed')->count(),
        'cancelled'  => $orders->where('status', 'cancelled')->count(),
    ];
    $filtered = $filter === 'all' ? $orders : $orders->where('status', $filter);
@endphp
```

**Replace** with:

```php
@php
    $statuses = ['all', 'pending', 'processing', 'completed', 'cancelled'];
@endphp
```

In the filter tabs loop, `$filter` and `$counts` are now passed from the controller as `$status` and `$counts`. Update the tab rendering from:

```html
{{ $filter === $s ? 'bg-coffee-primary text-white' : '...' }}
```

To:

```html
{{ $status === $s ? 'bg-coffee-primary text-white' : '...' }}
```

And the count display:

```html
<span class="opacity-70">({{ $counts[$s] }})</span>
```

This is the same key name, no change needed.

Change `@forelse($filtered as $order)` to:

```html
@forelse($orders as $order)
```

After the closing `</div>` of the `bg-white rounded-xl` table wrapper, add:

```html
@if($orders->hasPages())
    <div class="mt-4">
        {{ $orders->links() }}
    </div>
@endif
```

- [ ] **Step 10: Run all tests**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="AdminMiddlewareTest|StockValidationTest|CustomerPagesTest|AdminPagesTest|Phase4Test|Phase5Test"
```

Expected: 31 tests passing (30 + 1 pagination test).

- [ ] **Step 11: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add app/Http/Controllers/Admin/OrderController.php app/Http/Controllers/Admin/ProductController.php app/Http/Controllers/Admin/UserController.php resources/views/admin/orders/index.blade.php resources/views/admin/products/index.blade.php resources/views/admin/users/index.blade.php app/Providers/AppServiceProvider.php && git commit -m "feat: add pagination to admin orders, products, and users"
```

---

## Task 3: Custom Error Pages

**Files:**
- Create: `resources/views/errors/404.blade.php`
- Create: `resources/views/errors/500.blade.php`

---

- [ ] **Step 1: Write a failing test**

Append to `tests/Feature/Phase5Test.php`:

```php
it('unknown route returns 404 with custom message', function () {
    $this->get('/this-route-definitely-does-not-exist-abc123')
        ->assertStatus(404)
        ->assertSee('Lost in the coffee aisle');
});
```

Run — expect FAIL (no custom error view yet):

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="Phase5Test::unknown_route_returns_404"
```

Expected: FAIL — "Lost in the coffee aisle" not found.

- [ ] **Step 2: Create 404.blade.php**

Create `resources/views/errors/404.blade.php`:

```html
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
```

- [ ] **Step 3: Create 500.blade.php**

Create `resources/views/errors/500.blade.php`:

```html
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
```

- [ ] **Step 4: Run test — expect pass**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="Phase5Test::unknown_route_returns_404"
```

Expected: PASS.

- [ ] **Step 5: Run all tests**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="AdminMiddlewareTest|StockValidationTest|CustomerPagesTest|AdminPagesTest|Phase4Test|Phase5Test"
```

Expected: 32 tests passing.

- [ ] **Step 6: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add resources/views/errors/404.blade.php resources/views/errors/500.blade.php && git commit -m "feat: add custom 404 and 500 error pages"
```

---

## Task 4: Image URL Accessor + .env.example

**Files:**
- Modify: `app/Models/Product.php`
- Modify: `resources/views/admin/products/edit.blade.php`
- Create: `.env.example`

---

- [ ] **Step 1: Write a failing test**

Append to `tests/Feature/Phase5Test.php`:

```php
it('product imgUrl returns asset path for seeded images', function () {
    $product = Product::factory()->create(['img' => 'images/americano.jpg']);
    expect($product->imgUrl())->toContain('images/americano.jpg');
});

it('product imgUrl returns storage path for uploaded images', function () {
    $product = Product::factory()->create(['img' => 'products/some-upload.jpg']);
    expect($product->imgUrl())->toContain('storage/products/some-upload.jpg');
});
```

Run — expect FAIL (`imgUrl()` method not defined):

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="Phase5Test::product_imgUrl"
```

Expected: FAIL with "Call to undefined method".

- [ ] **Step 2: Add imgUrl() to Product model**

Read `app/Models/Product.php`. Add the method after the `$casts` property:

```php
public function imgUrl(): ?string
{
    if (!$this->img) {
        return null;
    }
    return \Illuminate\Support\Str::startsWith($this->img, 'images/')
        ? asset($this->img)
        : asset('storage/' . $this->img);
}
```

The full `app/Models/Product.php` becomes:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'desc', 'price', 'img', 'quantity', 'category', 'is_special'];

    protected $casts = ['is_special' => 'boolean'];

    public function imgUrl(): ?string
    {
        if (!$this->img) {
            return null;
        }
        return \Illuminate\Support\Str::startsWith($this->img, 'images/')
            ? asset($this->img)
            : asset('storage/' . $this->img);
    }
}
```

- [ ] **Step 3: Run imgUrl tests — expect pass**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="Phase5Test::product_imgUrl"
```

Expected: 2 tests PASS.

- [ ] **Step 4: Update admin product edit view to show image preview**

Read `resources/views/admin/products/edit.blade.php`. Find the image section:

```html
@if($product->img)
    <p class="text-xs text-coffee-muted mb-1">Current: {{ $product->img }}</p>
@endif
```

Replace with:

```html
@if($product->img)
    <div class="mb-2">
        <img src="{{ $product->imgUrl() }}" alt="{{ $product->name }}"
             class="h-24 w-24 object-cover rounded-lg border border-coffee-muted">
        <p class="text-xs text-coffee-muted mt-1">{{ $product->img }}</p>
    </div>
@endif
```

- [ ] **Step 5: Create .env.example**

Create `.env.example`:

```
APP_NAME=Beanie
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

LOG_CHANNEL=stack
LOG_LEVEL=debug

# SQLite (default for local dev)
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite

# Alternatively, for MySQL:
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=beanie
# DB_USERNAME=root
# DB_PASSWORD=

BROADCAST_DRIVER=log
CACHE_DRIVER=file
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
SESSION_LIFETIME=120

# Mail — defaults to log driver for local dev
MAIL_MAILER=log
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"
```

- [ ] **Step 6: Run all tests**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="AdminMiddlewareTest|StockValidationTest|CustomerPagesTest|AdminPagesTest|Phase4Test|Phase5Test"
```

Expected: 34 tests passing (32 + 2 imgUrl tests).

- [ ] **Step 7: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add app/Models/Product.php resources/views/admin/products/edit.blade.php .env.example && git commit -m "feat: add Product::imgUrl() accessor, show image preview in admin edit, add .env.example"
```

---

## Task 5: Feature Tests

**Files:**
- Create: `tests/Feature/MenuTest.php`
- Create: `tests/Feature/OrderTest.php`
- Create: `tests/Feature/AdminTest.php`
- Create: `tests/Feature/AuthTest.php`

These tests are additive — they cover scenarios not fully exercised by existing tests.

**Existing test coverage to avoid duplicating:**
- `CustomerPagesTest`: page load checks for `/`, `/menus`, `/checkout`, `/order/status`, login, register
- `AdminMiddlewareTest`: unauthenticated redirect, non-admin redirect, admin allowed
- `StockValidationTest`: rejects zero stock, rejects insufficient stock, accepts sufficient stock
- `Phase4Test`: category attributes, search input, special product landing page, payment flash messages

---

- [ ] **Step 1: Write MenuTest**

Create `tests/Feature/MenuTest.php`:

```php
<?php

use App\Models\Product;

it('menu page displays product names from the database', function () {
    Product::factory()->create(['name' => 'Dragon Latte', 'quantity' => 5]);
    Product::factory()->create(['name' => 'Moonshine Cold Brew', 'quantity' => 5]);

    $this->get('/menus')
        ->assertStatus(200)
        ->assertSee('Dragon Latte')
        ->assertSee('Moonshine Cold Brew');
});

it('menu page shows sold-out label for out-of-stock products', function () {
    Product::factory()->create(['name' => 'Empty Cup', 'quantity' => 0]);

    $this->get('/menus')
        ->assertStatus(200)
        ->assertSee('Sold Out');
});

it('menu page shows low stock label for products with fewer than 5 items', function () {
    Product::factory()->create(['name' => 'Rare Brew', 'quantity' => 3]);

    $this->get('/menus')
        ->assertStatus(200)
        ->assertSee('Only 3 left');
});
```

Run:

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=MenuTest
```

Expected: 3 tests pass. If any fail, read `resources/views/menus.blade.php` to check the exact text used for "Sold Out" and "Only N left" and adjust the assertions.

- [ ] **Step 2: Write OrderTest**

Create `tests/Feature/OrderTest.php`:

```php
<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\User;

it('authenticated user can place a valid order and stock is decremented', function () {
    $user    = User::factory()->create();
    $product = Product::factory()->create(['price' => 12.00, 'quantity' => 8]);

    $this->actingAs($user)
        ->post('/orders', [
            'name'           => $user->name,
            'email'          => $user->email,
            'cart'           => json_encode([$product->id => 3]),
            'payment_method' => 'cod',
        ])
        ->assertRedirect(route('order.success'));

    expect($product->fresh()->quantity)->toBe(5);
    expect(Order::where('user_id', $user->id)->count())->toBe(1);
});

it('order total is calculated correctly from cart items', function () {
    $user    = User::factory()->create();
    $product = Product::factory()->create(['price' => 9.50, 'quantity' => 20]);

    $this->actingAs($user)
        ->post('/orders', [
            'name'           => $user->name,
            'email'          => $user->email,
            'cart'           => json_encode([$product->id => 2]),
            'payment_method' => 'cod',
        ])
        ->assertRedirect(route('order.success'));

    $order = Order::where('user_id', $user->id)->first();
    expect((float) $order->total)->toBe(19.0);
});
```

Run:

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=OrderTest
```

Expected: 2 tests pass.

- [ ] **Step 3: Write AdminTest**

Create `tests/Feature/AdminTest.php`:

```php
<?php

use App\Models\Order;
use App\Models\User;

it('admin can update an order status', function () {
    $admin = adminUser();
    $order = Order::factory()->create(['status' => 'pending']);

    $this->actingAs($admin)
        ->put(route('admin.orders.updateStatus', $order->id), ['status' => 'completed'])
        ->assertRedirect();

    expect($order->fresh()->status)->toBe('completed');
});

it('non-admin cannot update order status', function () {
    $user  = User::factory()->create();
    $order = Order::factory()->create(['status' => 'pending']);

    $this->actingAs($user)
        ->put(route('admin.orders.updateStatus', $order->id), ['status' => 'completed'])
        ->assertRedirect(route('welcome'));
});
```

For this test you need an `Order` factory. Check if one exists:

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=AdminTest
```

If the test fails with "Target class [OrderFactory] does not exist", create `database/factories/OrderFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'user_id'        => User::factory(),
            'customer_name'  => $this->faker->name(),
            'customer_email' => $this->faker->email(),
            'total'          => $this->faker->randomFloat(2, 5, 100),
            'payment_method' => 'cod',
            'status'         => 'pending',
        ];
    }
}
```

Then add `use HasFactory;` to `app/Models/Order.php` if not already present.

Re-run:

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=AdminTest
```

Expected: 2 tests pass.

- [ ] **Step 4: Write AuthTest**

Create `tests/Feature/AuthTest.php`:

```php
<?php

use App\Models\User;

it('profile page requires authentication', function () {
    $this->get(route('profile'))
        ->assertRedirect(route('login'));
});

it('authenticated user can view their profile', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile'))
        ->assertStatus(200)
        ->assertSee($user->name);
});

it('order status page requires authentication', function () {
    $this->get(route('order.status'))
        ->assertRedirect(route('login'));
});
```

Run:

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=AuthTest
```

Expected: 3 tests pass. If the profile page test fails, read `resources/views/profile.blade.php` to confirm it shows `$user->name` and adjust the assertion.

- [ ] **Step 5: Run full Phase 5 suite**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="AdminMiddlewareTest|StockValidationTest|CustomerPagesTest|AdminPagesTest|Phase4Test|Phase5Test|MenuTest|OrderTest|AdminTest|AuthTest"
```

Expected: **44 tests passing** (34 from Tasks 1–4 + 3 MenuTest + 2 OrderTest + 2 AdminTest + 3 AuthTest).

If `OrderFactory` was created, the count may differ slightly. Confirm by running and adjusting.

- [ ] **Step 6: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add tests/Feature/MenuTest.php tests/Feature/OrderTest.php tests/Feature/AdminTest.php tests/Feature/AuthTest.php && git commit -m "test: add feature tests for menu, orders, admin actions, and auth flows"
```

If `OrderFactory` was also created:

```
cd D:\Projects\WebAppProject\Beanie && git add database/factories/OrderFactory.php app/Models/Order.php tests/Feature/MenuTest.php tests/Feature/OrderTest.php tests/Feature/AdminTest.php tests/Feature/AuthTest.php && git commit -m "test: add feature tests for menu, orders, admin actions, and auth flows"
```

---

## Final Check: Run All Tests

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="AdminMiddlewareTest|StockValidationTest|CustomerPagesTest|AdminPagesTest|Phase4Test|Phase5Test|MenuTest|OrderTest|AdminTest|AuthTest"
```

Expected: **44 tests passing**.

---

## Phase 5 Complete ✓

The app now has:
- Form Request classes for product create/update and order placement — validation decoupled from controllers
- Pagination (15 items per page) on admin orders, products, and users pages; order tab counts from DB not PHP
- Custom 404 ("Lost in the coffee aisle") and 500 ("The espresso machine broke") error pages using the customer layout
- `Product::imgUrl()` accessor handling both seeded (`public/images/`) and uploaded (`storage/products/`) image paths; admin product edit shows image preview
- `.env.example` documenting all required environment keys
- 17 new feature tests covering menu display, order placement + stock decrement, admin status updates, and auth-gated routes

**Project complete through Phase 5.**

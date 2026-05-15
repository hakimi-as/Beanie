# Beanie Phase 4 — Feature Enhancements Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add product categories, menu search, Today's Special, an admin view composer for sidebar counts, and fix the random payment failure.

**Architecture:** A new `category` string column and `is_special` boolean column are added to `products` via migrations. The seeder and ProductFactory are updated. The admin ProductController gains two new actions (`toggleSpecial`, plus category in `store`/`update`). The menu page's category filter is wired to real DB data and gains a client-side search. The landing page hero conditionally shows the special product. Sidebar badge counts are moved from inline Blade `@php` to a view composer in `AppServiceProvider`. Payment simulation is made deterministic.

**Tech Stack:** Laravel 12, Blade, Tailwind CSS (Vite-compiled, coffee tokens), Pest, SQLite.

---

## Known State Going In (Phases 1–3 Complete)

- `products` table: `id`, `name`, `desc`, `price`, `img`, `quantity`
- `Product::$fillable`: `['name', 'desc', 'price', 'img', 'quantity']`
- `database/factories/ProductFactory.php` exists (created Phase 1)
- `resources/views/menus.blade.php` uses `data-category="all"` hardcoded; category filter pills exist but only show everything
- `resources/views/admin/layouts/admin.blade.php` has an `@php` block that queries Order and ContactForm counts directly
- `processPayment()` in `OrderController` uses `rand(0, 1)` for non-COD
- `AppServiceProvider::register()` has a broken singleton binding (pre-existing bug — do NOT touch `register()`)

---

## File Map

| Action | File | Purpose |
|--------|------|---------|
| Create migration | `database/migrations/2026_05_15_000003_add_category_to_products_table.php` | Add `category` column, seed existing products |
| Modify | `app/Models/Product.php` | Add `category` to fillable |
| Modify | `database/seeders/ProductSeeder.php` | Add `category` to each product |
| Modify | `database/factories/ProductFactory.php` | Add `category` default |
| Modify | `app/Http/Controllers/Admin/ProductController.php` | Add `category` to store/update |
| Modify | `resources/views/admin/products/create.blade.php` | Add category dropdown |
| Modify | `resources/views/admin/products/edit.blade.php` | Add category dropdown pre-filled |
| Modify | `resources/views/admin/products/index.blade.php` | Add category badge column |
| Modify | `resources/views/menus.blade.php` | Wire `data-category`, add search input + JS |
| Create migration | `database/migrations/2026_05_15_000004_add_is_special_to_products_table.php` | Add `is_special` column |
| Modify | `app/Models/Product.php` | Add `is_special` to fillable + casts |
| Modify | `database/factories/ProductFactory.php` | Add `is_special` default |
| Modify | `app/Http/Controllers/Admin/ProductController.php` | Add `toggleSpecial` method |
| Modify | `routes/web.php` | Add `products.toggleSpecial` route, pass `$special` to root |
| Modify | `resources/views/admin/products/index.blade.php` | Add ⭐ toggle button |
| Modify | `resources/views/welcome.blade.php` | Show special product in hero |
| Modify | `app/Providers/AppServiceProvider.php` | Register view composer in `boot()` |
| Modify | `resources/views/admin/layouts/admin.blade.php` | Remove inline `@php` count queries |
| Modify | `app/Http/Controllers/OrderController.php` | Fix `processPayment`, add flash messages |
| Create | `tests/Feature/Phase4Test.php` | Feature tests for Phase 4 |

---

## Task 1: Product Categories (Migration + Model + Seeder + Admin UI)

**Files:**
- Create: `database/migrations/2026_05_15_000003_add_category_to_products_table.php`
- Modify: `app/Models/Product.php`
- Modify: `database/seeders/ProductSeeder.php`
- Modify: `database/factories/ProductFactory.php`
- Modify: `app/Http/Controllers/Admin/ProductController.php`
- Modify: `resources/views/admin/products/create.blade.php`
- Modify: `resources/views/admin/products/edit.blade.php`
- Modify: `resources/views/admin/products/index.blade.php`
- Create: `tests/Feature/Phase4Test.php`

---

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Phase4Test.php`:

```php
<?php

use App\Models\Product;

it('menu page shows products with category data attributes', function () {
    Product::factory()->create(['category' => 'hot']);
    Product::factory()->create(['category' => 'cold']);

    $this->get('/menus')
        ->assertStatus(200)
        ->assertSee('data-category="hot"', false)
        ->assertSee('data-category="cold"', false);
});
```

Run — expect FAIL (no `category` column yet):

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=Phase4Test
```

Expected: FAIL — `SQLSTATE` or column error.

- [ ] **Step 2: Create the category migration**

Create `database/migrations/2026_05_15_000003_add_category_to_products_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('category')->default('hot')->after('img');
        });

        // Assign categories to existing seeded products
        $hot = ['Americano', 'Espresso', 'Latte', 'Cappuccino', 'Mocha',
                'Flat White', 'Macchiato', 'Chai Latte', 'Caramel Macchiato', 'Vanilla Latte'];
        $cold = ['Iced Coffee', 'Cold Brew'];
        $special = ['Affogato', 'Matcha Latte', 'Hot Chocolate'];

        DB::table('products')->whereIn('name', $hot)->update(['category' => 'hot']);
        DB::table('products')->whereIn('name', $cold)->update(['category' => 'cold']);
        DB::table('products')->whereIn('name', $special)->update(['category' => 'special']);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }
};
```

- [ ] **Step 3: Run the migration**

```
cd D:\Projects\WebAppProject\Beanie && php artisan migrate
```

Expected: `Migrating: 2026_05_15_000003_add_category_to_products_table` → done.

- [ ] **Step 4: Update Product model**

Read `app/Models/Product.php`. Update `$fillable`:

```php
protected $fillable = ['name', 'desc', 'price', 'img', 'quantity', 'category'];
```

- [ ] **Step 5: Update ProductFactory**

Read `database/factories/ProductFactory.php`. Add `category` to the `definition()` return array:

```php
'category' => 'hot',
```

- [ ] **Step 6: Update ProductSeeder**

Read `database/seeders/ProductSeeder.php`. Add `'category'` to each `Product::create()` call:

```php
// HOT drinks
Product::create(['name' => 'Americano', 'desc' => 'Our classic, smooth, black coffee.', 'price' => 6.00, 'quantity' => 20, 'img' => 'images/americano.jpg', 'category' => 'hot']);
Product::create(['name' => 'Espresso', 'desc' => 'Strong, rich, and bold espresso shot.', 'price' => 6.00, 'quantity' => 20, 'img' => 'images/espresso.jpg', 'category' => 'hot']);
Product::create(['name' => 'Latte', 'desc' => 'Smooth espresso with steamed milk and foam.', 'price' => 8.50, 'quantity' => 20, 'img' => 'images/latte.jpg', 'category' => 'hot']);
Product::create(['name' => 'Cappuccino', 'desc' => 'Espresso with steamed milk and thick foam.', 'price' => 8.50, 'quantity' => 20, 'img' => 'images/cappuccino.jpg', 'category' => 'hot']);
Product::create(['name' => 'Mocha', 'desc' => 'Chocolate-flavored variant of a latte.', 'price' => 9.50, 'quantity' => 20, 'img' => 'images/mocha.jpg', 'category' => 'hot']);
Product::create(['name' => 'Flat White', 'desc' => 'Espresso with steamed milk but no foam.', 'price' => 6.50, 'quantity' => 20, 'img' => 'images/flat_white.jpg', 'category' => 'hot']);
Product::create(['name' => 'Macchiato', 'desc' => 'Espresso with a small amount of foam.', 'price' => 9.50, 'quantity' => 20, 'img' => 'images/macchiato.jpg', 'category' => 'hot']);
Product::create(['name' => 'Chai Latte', 'desc' => 'Spiced tea latte with steamed milk.', 'price' => 9.50, 'quantity' => 20, 'img' => 'images/chai_latte.jpg', 'category' => 'hot']);
Product::create(['name' => 'Caramel Macchiato', 'desc' => 'Espresso with caramel and milk.', 'price' => 9.50, 'quantity' => 20, 'img' => 'images/caramel_macchiato.jpg', 'category' => 'hot']);
Product::create(['name' => 'Vanilla Latte', 'desc' => 'Latte with vanilla syrup.', 'price' => 10.50, 'quantity' => 20, 'img' => 'images/vanilla_latte.jpg', 'category' => 'hot']);

// COLD drinks
Product::create(['name' => 'Iced Coffee', 'desc' => 'Cold brewed coffee with ice.', 'price' => 6.50, 'quantity' => 20, 'img' => 'images/iced_coffee.jpg', 'category' => 'cold']);
Product::create(['name' => 'Cold Brew', 'desc' => 'Slow-steeped cold brewed coffee.', 'price' => 6.00, 'quantity' => 20, 'img' => 'images/cold_brew.jpg', 'category' => 'cold']);

// SPECIAL drinks
Product::create(['name' => 'Affogato', 'desc' => 'Espresso poured over vanilla ice cream.', 'price' => 10.90, 'quantity' => 20, 'img' => 'images/affogato.jpg', 'category' => 'special']);
Product::create(['name' => 'Matcha Latte', 'desc' => 'Green tea latte made from matcha powder.', 'price' => 9.50, 'quantity' => 20, 'img' => 'images/matcha_latte.jpg', 'category' => 'special']);
Product::create(['name' => 'Hot Chocolate', 'desc' => 'Rich and creamy hot chocolate.', 'price' => 12.90, 'quantity' => 20, 'img' => 'images/hot_chocolate.jpg', 'category' => 'special']);
```

Replace the entire `run()` method body with the above. The old seeder had all products in one flat list; this restructures them by category.

- [ ] **Step 7: Add category to ProductController store() and update()**

Read `app/Http/Controllers/Admin/ProductController.php`.

In `store()`, add `'category'` to validation and data:
```php
$request->validate([
    'name'     => 'required|string',
    'desc'     => 'nullable|string',
    'price'    => 'required|numeric',
    'quantity' => 'required|integer|min:0',
    'category' => 'required|in:hot,cold,special',
    'img'      => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
]);

$data = $request->only('name', 'desc', 'price', 'quantity', 'category');
```

In `update()`, same change — add `'category' => 'required|in:hot,cold,special'` to validation and add `'category'` to `$request->only(...)`.

- [ ] **Step 8: Add category dropdown to products/create.blade.php**

Read `resources/views/admin/products/create.blade.php`. Add a category select field between the price/quantity grid and the image field:

```html
<div>
    <label class="block text-sm font-semibold text-coffee-text mb-1">Category</label>
    <select name="category"
            class="w-full border border-coffee-muted rounded-lg px-3 py-2 text-coffee-text bg-coffee-bg focus:outline-none focus:border-coffee-primary">
        <option value="hot"     {{ old('category', 'hot') === 'hot'     ? 'selected' : '' }}>Hot ☕</option>
        <option value="cold"    {{ old('category', 'hot') === 'cold'    ? 'selected' : '' }}>Cold 🧊</option>
        <option value="special" {{ old('category', 'hot') === 'special' ? 'selected' : '' }}>Special ✨</option>
    </select>
</div>
```

- [ ] **Step 9: Add category dropdown to products/edit.blade.php**

Read `resources/views/admin/products/edit.blade.php`. Add the same select field, but pre-filling from `$product->category`:

```html
<div>
    <label class="block text-sm font-semibold text-coffee-text mb-1">Category</label>
    <select name="category"
            class="w-full border border-coffee-muted rounded-lg px-3 py-2 text-coffee-text bg-coffee-bg focus:outline-none focus:border-coffee-primary">
        <option value="hot"     {{ old('category', $product->category) === 'hot'     ? 'selected' : '' }}>Hot ☕</option>
        <option value="cold"    {{ old('category', $product->category) === 'cold'    ? 'selected' : '' }}>Cold 🧊</option>
        <option value="special" {{ old('category', $product->category) === 'special' ? 'selected' : '' }}>Special ✨</option>
    </select>
</div>
```

- [ ] **Step 10: Add category badge to products/index.blade.php**

Read `resources/views/admin/products/index.blade.php`. In the table `<thead>`, add a `Category` column header after `Name`:

```html
<th class="px-5 py-3 text-left font-semibold">Category</th>
```

In the table body rows, add the category badge cell after the Name cell:

```html
<td class="px-5 py-3">
    @php
        $catColors = ['hot' => 'bg-amber-100 text-amber-700', 'cold' => 'bg-blue-100 text-blue-700', 'special' => 'bg-purple-100 text-purple-700'];
        $catLabels = ['hot' => 'Hot ☕', 'cold' => 'Cold 🧊', 'special' => 'Special ✨'];
    @endphp
    <span class="text-xs font-medium px-2 py-0.5 rounded-full {{ $catColors[$product->category] ?? 'bg-gray-100 text-gray-600' }}">
        {{ $catLabels[$product->category] ?? $product->category }}
    </span>
</td>
```

Also update the `colspan="4"` in the `@empty` row to `colspan="5"`.

- [ ] **Step 11: Run tests**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=Phase4Test
```

Expected: 1 test passes.

Also run full suite to check nothing broke:
```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="AdminMiddlewareTest|StockValidationTest|CustomerPagesTest|AdminPagesTest|Phase4Test"
```

Expected: 21 tests passing.

- [ ] **Step 12: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add database/migrations/2026_05_15_000003_add_category_to_products_table.php app/Models/Product.php database/seeders/ProductSeeder.php database/factories/ProductFactory.php app/Http/Controllers/Admin/ProductController.php resources/views/admin/products/create.blade.php resources/views/admin/products/edit.blade.php resources/views/admin/products/index.blade.php tests/Feature/Phase4Test.php && git commit -m "feat: add product categories with migration, admin UI, and seeder"
```

---

## Task 2: Menu Category Wiring + Search

**Files:**
- Modify: `resources/views/menus.blade.php`

---

- [ ] **Step 1: Update the test**

Append to `tests/Feature/Phase4Test.php`:

```php
it('menu page search input is present', function () {
    $this->get('/menus')->assertStatus(200)->assertSee('menu-search');
});
```

Run — expect FAIL (search input not in menu page yet):

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=Phase4Test
```

Expected: 1 pass (category test), 1 fail (search).

- [ ] **Step 2: Read menus.blade.php**

Read `resources/views/menus.blade.php` to understand the current structure before editing.

- [ ] **Step 3: Wire data-category and add search input**

In `resources/views/menus.blade.php`, make the following changes:

**Change 1** — Add search input above the category pills. Replace the opening `<div class="flex gap-3 mb-8 flex-wrap" id="category-filters">` line with:

```html
{{-- Search input --}}
<div class="mb-5">
    <input type="text" id="menu-search" placeholder="Search drinks..."
           class="w-full md:w-72 border border-coffee-muted rounded-full px-5 py-2.5 text-sm text-coffee-text bg-white focus:outline-none focus:border-coffee-primary transition-colors">
</div>

{{-- Category pills --}}
<div class="flex gap-3 mb-8 flex-wrap" id="category-filters">
```

**Change 2** — Update the product card `data-category` attribute. Change:
```html
data-category="all"
```
to:
```html
data-category="{{ $product->category }}"
```

**Change 3** — Replace the entire `// Category filter pills` JS block at the bottom of the `<script>` tag (inside the IIFE). Replace from `// Category filter pills` down to the closing `});` of the forEach with:

```javascript
// Combined filter: both category pill and search query
function applyFilters() {
    const query = (document.getElementById('menu-search')?.value || '').toLowerCase().trim();
    const activePill = document.querySelector('.filter-pill.bg-coffee-primary');
    const activeFilter = activePill ? activePill.dataset.filter : 'all';
    document.querySelectorAll('.product-card').forEach(function(card) {
        const nameMatch = !query || (card.dataset.name || '').toLowerCase().includes(query);
        const catMatch = activeFilter === 'all' || card.dataset.category === activeFilter;
        card.style.display = (nameMatch && catMatch) ? '' : 'none';
    });
}

// Category pills
document.querySelectorAll('.filter-pill').forEach(function(pill) {
    pill.addEventListener('click', function() {
        document.querySelectorAll('.filter-pill').forEach(function(p) {
            p.classList.remove('bg-coffee-primary', 'text-white', 'border-coffee-primary');
            p.classList.add('bg-transparent', 'text-coffee-text', 'border-coffee-muted');
        });
        this.classList.remove('bg-transparent', 'text-coffee-text', 'border-coffee-muted');
        this.classList.add('bg-coffee-primary', 'text-white', 'border-coffee-primary');
        applyFilters();
    });
});

// Search input
const searchInput = document.getElementById('menu-search');
if (searchInput) {
    searchInput.addEventListener('input', applyFilters);
}
```

- [ ] **Step 4: Run tests**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=Phase4Test
```

Expected: 2 tests pass.

- [ ] **Step 5: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add resources/views/menus.blade.php && git commit -m "feat: wire menu category filter to DB and add client-side search"
```

---

## Task 3: Today's Special

**Files:**
- Create: `database/migrations/2026_05_15_000004_add_is_special_to_products_table.php`
- Modify: `app/Models/Product.php`
- Modify: `database/factories/ProductFactory.php`
- Modify: `app/Http/Controllers/Admin/ProductController.php`
- Modify: `routes/web.php`
- Modify: `resources/views/admin/products/index.blade.php`
- Modify: `resources/views/welcome.blade.php`

---

- [ ] **Step 1: Write failing tests**

Append to `tests/Feature/Phase4Test.php`:

```php
it('landing page view contains special key', function () {
    $this->get('/')->assertViewHas('special');
});

it('landing page special is null when no product marked', function () {
    $this->get('/')
        ->assertViewHas('special', null);
});

it('landing page special contains the marked product', function () {
    $product = Product::factory()->create(['is_special' => true, 'name' => 'Magic Brew']);
    $this->get('/')
        ->assertViewHas('special', fn ($s) => $s?->name === 'Magic Brew');
});
```

Run — expect FAIL (no `is_special` column or view key yet):

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=Phase4Test
```

Expected: 2 pass, 3 fail.

- [ ] **Step 2: Create the is_special migration**

Create `database/migrations/2026_05_15_000004_add_is_special_to_products_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_special')->default(false)->after('category');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('is_special');
        });
    }
};
```

- [ ] **Step 3: Run the migration**

```
cd D:\Projects\WebAppProject\Beanie && php artisan migrate
```

Expected: `Migrating: 2026_05_15_000004_add_is_special_to_products_table` → done.

- [ ] **Step 4: Update Product model**

Read `app/Models/Product.php`. Add `is_special` to `$fillable` and add `$casts`:

```php
protected $fillable = ['name', 'desc', 'price', 'img', 'quantity', 'category', 'is_special'];

protected $casts = ['is_special' => 'boolean'];
```

- [ ] **Step 5: Update ProductFactory**

Read `database/factories/ProductFactory.php`. Add `is_special` to the `definition()` return:

```php
'is_special' => false,
```

- [ ] **Step 6: Add toggleSpecial to ProductController**

Read `app/Http/Controllers/Admin/ProductController.php`. Add this method:

```php
public function toggleSpecial($id)
{
    $product = Product::findOrFail($id);
    if (!$product->is_special) {
        Product::where('is_special', true)->update(['is_special' => false]);
    }
    $product->is_special = !$product->is_special;
    $product->save();

    $msg = $product->is_special
        ? "'{$product->name}' is now Today's Special."
        : 'Special removed.';
    return redirect()->back()->with('success', $msg);
}
```

- [ ] **Step 7: Add toggleSpecial route**

Read `routes/web.php`. Inside the admin prefix group, after the `products.updateQuantity` route line, add:

```php
Route::post('products/{id}/toggle-special', [ProductController::class, 'toggleSpecial'])
    ->name('products.toggleSpecial');
```

- [ ] **Step 8: Update the root route to pass $special**

Read `routes/web.php`. Find the root route:

```php
Route::get('/', function () {
    $featured = \App\Models\Product::where('quantity', '>', 0)->take(3)->get();
    return view('welcome', compact('featured'))->with('message', session('message'));
})->name('welcome');
```

Replace with:

```php
Route::get('/', function () {
    $featured = \App\Models\Product::where('quantity', '>', 0)->take(3)->get();
    $special  = \App\Models\Product::where('is_special', true)->first();
    return view('welcome', compact('featured', 'special'))->with('message', session('message'));
})->name('welcome');
```

- [ ] **Step 9: Run failing tests — expect them to now pass**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=Phase4Test
```

Expected: 5 tests pass (the 3 new tests + the 2 from before).

- [ ] **Step 10: Add ⭐ toggle button to products/index.blade.php**

Read `resources/views/admin/products/index.blade.php`. In the Actions cell (the last `<td>`), add the toggle form before the Edit link:

```html
<form method="POST" action="{{ route('admin.products.toggleSpecial', $product->id) }}" class="inline">
    @csrf
    <button type="submit"
            title="{{ $product->is_special ? 'Remove Special' : 'Mark as Today\'s Special' }}"
            class="text-xs mr-2 {{ $product->is_special ? 'text-yellow-500 font-bold' : 'text-coffee-muted hover:text-yellow-500' }} transition-colors">
        ⭐
    </button>
</form>
```

- [ ] **Step 11: Add Today's Special badge to welcome.blade.php**

Read `resources/views/welcome.blade.php`. Inside the hero `<section>`, between the `<div class="text-8xl mb-6">☕</div>` line and the `<h1>` heading, add:

```html
@if(isset($special) && $special)
<div class="inline-flex items-center gap-2 bg-white/20 backdrop-blur-sm border border-white/30 rounded-full px-5 py-2 mb-4">
    <span class="text-yellow-300 text-lg">⭐</span>
    <span class="text-white text-sm font-semibold">Today's Special: {{ $special->name }} — RM {{ number_format($special->price, 2) }}</span>
</div>
@endif
```

- [ ] **Step 12: Run all tests**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="AdminMiddlewareTest|StockValidationTest|CustomerPagesTest|AdminPagesTest|Phase4Test"
```

Expected: 21 tests passing.

- [ ] **Step 13: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add database/migrations/2026_05_15_000004_add_is_special_to_products_table.php app/Models/Product.php database/factories/ProductFactory.php app/Http/Controllers/Admin/ProductController.php routes/web.php resources/views/admin/products/index.blade.php resources/views/welcome.blade.php && git commit -m "feat: add today's special toggle for admin and hero badge on landing page"
```

---

## Task 4: Admin View Composer

**Files:**
- Modify: `app/Providers/AppServiceProvider.php`
- Modify: `resources/views/admin/layouts/admin.blade.php`

---

- [ ] **Step 1: Read AppServiceProvider.php**

Read `app/Providers/AppServiceProvider.php` to see the current `boot()` method. **Do NOT modify `register()`** — it has a pre-existing binding that is not in scope for this task.

- [ ] **Step 2: Add view composer to AppServiceProvider::boot()**

Replace the `boot()` method body with the view composer registration:

```php
public function boot(): void
{
    \Illuminate\Support\Facades\View::composer('admin.layouts.admin', function ($view) {
        $view->with([
            'pendingCount' => \App\Models\Order::where('status', 'pending')->count(),
            'unreadCount'  => \App\Models\ContactForm::where('is_read', false)->count(),
        ]);
    });
}
```

- [ ] **Step 3: Remove inline @php block from admin layout**

Read `resources/views/admin/layouts/admin.blade.php`. Find and remove the `@php` block that queries the counts:

```blade
@php
    $pendingCount = \App\Models\Order::where('status', 'pending')->count();
    $unreadCount  = \App\Models\ContactForm::where('is_read', false)->count();
@endphp
```

Delete those 4 lines. The variables `$pendingCount` and `$unreadCount` are now provided by the view composer — the rest of the layout template can stay exactly as-is.

- [ ] **Step 4: Run tests — all 21 must still pass**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="AdminMiddlewareTest|StockValidationTest|CustomerPagesTest|AdminPagesTest|Phase4Test"
```

Expected: 21 tests pass. If any AdminPagesTest tests fail, it means the view composer is not providing the variables correctly — double-check the composer is registered against `'admin.layouts.admin'` (matches the view path used by `@extends`).

- [ ] **Step 5: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add app/Providers/AppServiceProvider.php resources/views/admin/layouts/admin.blade.php && git commit -m "feat: move admin sidebar badge counts to view composer"
```

---

## Task 5: Payment Simulation Fix

**Files:**
- Modify: `app/Http/Controllers/OrderController.php`

---

- [ ] **Step 1: Write the failing test**

Append to `tests/Feature/Phase4Test.php`:

```php
use App\Models\User;

it('non-COD payment always redirects to order success', function () {
    $user    = User::factory()->create();
    $product = Product::factory()->create(['price' => 10.00, 'quantity' => 10]);

    $this->actingAs($user)
        ->post('/orders', [
            'name'           => $user->name,
            'email'          => $user->email,
            'cart'           => json_encode([$product->id => 1]),
            'payment_method' => 'online_transfer',
        ])
        ->assertRedirect(route('order.success'));
});
```

Run — may pass or fail randomly (50/50 due to `rand(0, 1)`):

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="Phase4Test::non_COD_payment"
```

Run it a few times to confirm the flakiness. After the fix it must always pass.

- [ ] **Step 2: Read OrderController.php**

Read `app/Http/Controllers/OrderController.php` to see the current `processPayment()` method and how it is called in `store()`.

- [ ] **Step 3: Fix processPayment and add flash messages**

In `app/Http/Controllers/OrderController.php`, replace the private `processPayment()` method:

```php
private function processPayment($method): bool
{
    return true;
}
```

In `store()`, find the block that checks `$paymentSuccess` and adds the flash message before the redirect to success. Currently `store()` ends the transaction with:

```php
return redirect()->route('order.success');
```

Change it to pass the payment method through so we can set the right flash. The cleanest approach: remove `processPayment()` call logic and flash inside `store()` after the transaction returns. Find:

```php
$paymentSuccess = $this->processPayment($validated['payment_method']);

if (!$paymentSuccess) {
    return redirect()->route('order.unsuccessful');
}
```

Replace with:

```php
$paymentSuccess = $this->processPayment($validated['payment_method']);

if (!$paymentSuccess) {
    return redirect()->route('order.unsuccessful');
}

$flashMessage = $validated['payment_method'] === 'cod'
    ? 'Order placed! We\'ll prepare your order.'
    : 'Payment received. Your order is confirmed.';
```

Then in the transaction closure's final redirect, add the flash:

```php
return redirect()->route('order.success')->with('message', $flashMessage);
```

**Note:** The `$flashMessage` variable is in the outer scope; to pass it into the closure, update the `use` clause:

```php
return DB::transaction(function () use ($cart, $validated, $flashMessage) {
    // ... existing code ...
    return redirect()->route('order.success')->with('message', $flashMessage);
});
```

- [ ] **Step 4: Run tests — must always pass now**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter=Phase4Test
```

Run this 3 times to confirm the payment test is no longer flaky. Expected: 6 tests pass every time.

- [ ] **Step 5: Run full suite**

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="AdminMiddlewareTest|StockValidationTest|CustomerPagesTest|AdminPagesTest|Phase4Test"
```

Expected: 26 tests passing (20 from Phases 1–3 + 6 new Phase4Test).

- [ ] **Step 6: Commit**

```
cd D:\Projects\WebAppProject\Beanie && git add app/Http/Controllers/OrderController.php tests/Feature/Phase4Test.php && git commit -m "feat: fix payment simulation to always succeed, add contextual flash messages"
```

---

## Final Check: Run All Tests

```
cd D:\Projects\WebAppProject\Beanie && php artisan test --filter="AdminMiddlewareTest|StockValidationTest|CustomerPagesTest|AdminPagesTest|Phase4Test"
```

Expected: **26 tests passing**.

---

## Phase 4 Complete ✓

The app now has:
- Category column on products (`hot` / `cold` / `special`), seeded and backfilled, with admin dropdown on create/edit and badge on index table
- Menu filter pills wired to real `data-category` values from the DB
- Client-side search above the filter pills, working in combination with category filter
- `is_special` boolean on products; admin can mark exactly one product as "Today's Special"; hero badge on landing page
- Admin sidebar badge counts (`pendingCount`, `unreadCount`) served by a view composer instead of inline Eloquent queries
- Payment simulation deterministically succeeds; COD and non-COD get appropriate flash messages

**Next:** `docs/superpowers/plans/2026-05-15-phase5-hardening.md`

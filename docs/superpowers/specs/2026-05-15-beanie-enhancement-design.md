# Beanie — Production-Grade Enhancement Design

**Date:** 2026-05-15
**Project:** Beanie (Laravel 12 coffee shop ordering system)
**Approach:** Phased Enhancement (Approach 2)

---

## 1. What Beanie Is

A Malaysian coffee shop online ordering web app. Customers browse 15 drinks, add to cart, place orders, and track status. Admins manage products, orders, users, and feedback. Currency is RM (Malaysian Ringgit).

**Current stack:** Laravel 12, Jetstream + Fortify, Livewire 3, Tailwind CSS, Vite, SQLite (dev), Pest.

---

## 2. Design System — Warm & Artisan

| Token | Value | Use |
|-------|-------|-----|
| Primary | `#7B3F00` | Buttons, active states, borders |
| Surface | `#FAF0DC` | Card backgrounds, hero areas |
| Background | `#FFF8EF` | Page background |
| Text | `#2C1A0E` | Body text, headings |
| Accent | `#A0522D` | Sienna — secondary actions, gradients |
| Muted | `#D2A679` | Labels, secondary text |
| Danger | `#DC2626` | Low stock, errors |
| Success | `#16A34A` | Completed states |

**Typography:** Georgia / system serif for headings; system sans-serif for body.

Tokens defined via `tailwind.config.js` `extend.colors.coffee.*`.

---

## 3. Architecture Decisions

- **Stack unchanged:** No new packages unless strictly necessary.
- **Cart:** `localStorage` on client, serialised as JSON, submitted via hidden `cart` field on checkout form. Persists across page loads within the same browser.
- **Auth:** Jetstream stays. Profile route switches from `session('profile_email')` → `auth()->user()` with `auth` middleware.
- **Admin guard:** `AdminMiddleware` checks `is_admin` boolean column on users table. Phase 1 adds this column via migration if not present and seeds the admin user with `is_admin = true`. Registered as `admin` in `bootstrap/app.php`.
- **Payment:** COD always succeeds. All other methods complete successfully (no random failure — removes the `rand(0,1)` behaviour). No real payment gateway in scope.
- **Images:** Products use `storage/products/` disk via `Storage::url()`. Seeder image paths updated to reference `public/images/` for bundled assets.
- **Categories:** New `category` enum column on `products` table (`hot`, `cold`, `special`). Existing products seeded with appropriate values.

---

## 4. Phase 1 — Foundation Fixes

**Goal:** Fix all broken/missing pieces without visual changes.

### 4.1 Admin Middleware + is_admin Column
- Add migration `add_is_admin_to_users_table` — boolean `is_admin` default `false` (skip if already exists)
- Update `AdminUserSeeder` to set `is_admin = true` on the admin user
- Create `app/Http/Middleware/AdminMiddleware.php` — checks `auth()->user()->is_admin`
- Redirects non-admin authenticated users to `/welcome` with error flash
- Register alias `admin` in `bootstrap/app.php`

### 4.2 Route Cleanup
- Consolidate 3 overlapping `admin` prefix groups into one:
  ```php
  Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(...)
  ```
- Remove duplicate registrations of `admin/orders`, `admin/products`, `admin/users`
- Move `PUT /admin/products/{id}/updateQuantity` inside the protected group

### 4.3 Profile Fix
- Replace `session('profile_email')` lookup with `auth()->user()`
- Add `auth` middleware to the profile route
- Remove the stale session-based lookup logic

### 4.4 Missing Order Success View
- Create `resources/views/orders/success.blade.php`
- Shows order confirmation: order number, items summary, "View My Orders" and "Back to Menu" links
- Named route `order.success` (already referenced in `OrderController`)

### 4.5 `desc` vs `description` Field Fix
- `ProductController@store` and `@update` use `description` key — DB column is `desc`
- Fix: change `$request->only('name', 'description', 'price')` → `$request->only('name', 'desc', 'price')`
- Rename form field in create/edit views to match

### 4.6 Stock Validation
- In `OrderController@store`, before creating the order, loop through cart items and check `$product->quantity >= $quantity`
- If any item is out of stock or has insufficient quantity, abort with a user-facing error and redirect back

### 4.7 Git Initialisation
- `git init` in project root
- `.gitignore`: add `.env`, `database/database.sqlite`, `storage/app/`, `node_modules/`, `public/build/`, `.superpowers/`
- Initial commit with the cleaned-up codebase

---

## 5. Phase 2 — Customer Experience Redesign

**Goal:** Full visual overhaul of all customer-facing pages.

### 5.1 Shared Customer Layout (`resources/views/layouts/app.blade.php`)

**Navbar (sticky, dark `#2C1A0E`):**
- Left: `☕ Beanie.` logo (links to `/`)
- Right: Menu · Contact · My Orders · `🛒 Cart (n)` · Login/Logout
- Cart count badge driven by `localStorage` item count via inline JS

**Footer:**
- Tagline: "Crafted with love, one cup at a time."
- Links: Menu, Contact, My Orders
- Copyright

### 5.2 Landing Page (`/`)

Root route redirects to `/welcome` — change to serve the landing view directly.

**Hero section:**
- Full-width, deep coffee gradient (`#3D1F0A` → `#7B3F00` → `#A0522D`)
- Large `☕` icon, headline "Crafted With Love", tagline "Fresh brews, warm moments, delivered to you."
- CTA button: "Browse Our Menu →" → `/menus`

**Feature strip (3 columns):**
- 🌿 Fresh Beans · ⚡ Quick Order · ❤️ Made With Care

**Featured Drinks (3 cards from DB):**
- First 3 in-stock products
- Each card: gradient image area, name, price, "Order Now" link

### 5.3 Menu Page (`/menus`)

**Category filter pills (All / Hot ☕ / Cold 🧊 / Special ✨):**
- Client-side JS filter — hides/shows cards without page reload
- Active pill: filled `#7B3F00` background; inactive: cream with brown border

**Product grid (2-column on desktop, 1-column on mobile):**

Each card:
- Gradient image area (colour varies by category)
- Name, description (truncated to 2 lines), price
- `+ Add` button → shows `−/qty/+` inline controls, highlights card with brown border
- Out-of-stock: greyed card, "Sold Out" disabled button
- Low stock (qty < 5): small "Only N left" label in amber

**Sticky checkout bar (bottom):**
- Hidden when cart is empty
- Shows: `🛒 N items · RM X.XX` and `Checkout →` button
- Wired to `localStorage` cart state

**Cart persistence:**
- `localStorage` key: `beanie_cart` — object `{ productId: quantity, ... }`
- On page load, restore cart state and re-render button states
- On checkout bar click → navigate to `/checkout`

### 5.4 Checkout Flow (`/checkout`)

**Route:** `GET /checkout` → `CheckoutController@index` (new controller, requires `auth` middleware). Renders the checkout page with cart data read client-side from `localStorage`. `POST /orders` remains in `OrderController@store`.

Single page, 3-step progress indicator at top.

**Step 1 — Cart Review:**
- List all cart items: image area, name, qty controls, line total
- Subtotal
- "Continue to Payment →" button
- "← Back to Menu" link

**Step 2 — Details + Payment:**
- Name field (pre-filled from `auth()->user()->name`)
- Email field (pre-filled from `auth()->user()->email`)
- Payment method selector (3 cards): 💵 Cash on Delivery · 📱 Online Transfer · 💳 Credit Card
- "Place Order →" submits to `POST /orders`
- Hidden `cart` field contains `localStorage` JSON

**Step 3 — Done (order.success view):**
- Success illustration (large `✅` or `☕`)
- "Order #N confirmed!" heading
- Items summary
- "View My Orders" and "Back to Menu" links

### 5.5 Order Status Page (`/order/status`)

- Requires `auth` middleware
- Cards per order: Order ID, date placed, items list (product name × qty), total, status badge
- Status badges: Pending (amber), Processing (blue), Completed (green), Cancelled (red)

### 5.6 Auth Pages

- Login and Register pages restyled to use the Warm & Artisan palette (currently use generic grey + blue Tailwind)
- Keep all Jetstream functionality intact — only restyle the blade views

---

## 6. Phase 3 — Admin Panel Redesign

**Goal:** Replace bare-bones admin with a professional management interface.

### 6.1 Admin Layout (`resources/views/admin/layouts/admin.blade.php`)

**Labelled sidebar (`#2C1A0E`, 200px wide):**
- Logo: `☕ Beanie Admin` at top
- Nav items with emoji icons:
  - 📊 Dashboard
  - 📦 Products
  - 🧾 Orders (with pending count badge)
  - 👥 Users
  - 💬 Feedback (with unread count badge)
  - 🚪 Logout (bottom)
- Active item: `#7B3F00` background

**Main area:** white card, rounded, shadow, `margin-left: 200px`

### 6.2 Dashboard (`/admin`)

`DashboardController@index` updated to pass all required data.

**KPI cards (row of 4):**
| Card | Data | Alert condition |
|------|------|----------------|
| Total Revenue | `sum(orders.total)` where status != cancelled | — |
| Orders Today | count of today's orders | — |
| Low Stock | count of products where qty < 5 | Red if > 0 |
| Unread Feedback | count of unread contact forms | Amber if > 0 |

**Weekly Orders Bar Chart:**
- Pure HTML/CSS — 7 bars, heights proportional to daily order count
- Data: `Order::selectRaw('DATE(created_at) as date, COUNT(*) as count')` for last 7 days
- Labels: Mon–Sun

**Pending Orders Queue:**
- Up to 5 most recent pending orders
- Each row: order ID, customer name, total, "Mark Complete" button (form POST to `PUT /admin/orders/{id}/status` with `status=completed`)
- "View All Orders →" link

**Top Sellers (this week):**
- `OrderItem` grouped by `product_name`, summed by `quantity`, top 4
- Rank medal + name + count + relative progress bar

### 6.3 Products Page

- Table: thumbnail, name, category badge, price, quantity (inline editable input), actions
- Low-stock rows (qty < 5): amber left border highlight
- Quantity updated via `PUT /admin/products/{id}/updateQuantity` with typed value (not +/- buttons)
- Add Product / Edit Product: proper form pages with all fields including category dropdown
- Delete: confirmation dialog

### 6.4 Orders Page

**Table columns:** ID, Customer, Items (count), Total, Date, Status, Actions

**Status dropdown:** `pending → processing → completed` or `cancelled`

**Filter tabs:** All · Pending · Processing · Completed · Cancelled

**Delete:** soft confirmation, redirect back with flash

### 6.5 Users Page

**Table columns:** ID, Name, Email, Joined, Orders (count), Delete

Order count: `$user->orders()->count()` — added to UserController query via `withCount('orders')`

### 6.6 Feedback Page

- Cards layout: name, email, message, date
- "Mark as Read" toggle — requires `is_read` boolean column on `contact_forms` (new migration)
- Unread badge count on sidebar driven by `ContactForm::where('is_read', false)->count()`

---

## 7. Phase 4 — Feature Enhancements

### 7.1 Product Categories
- New migration: `add_category_to_products_table` — `enum('hot','cold','special')` default `hot`
- Existing products seeded: Americano/Espresso/Latte/etc → `hot`; Iced Coffee/Cold Brew → `cold`; Affogato/Matcha Latte/Hot Chocolate → `special`
- Category dropdown added to admin product create/edit forms
- Menu filter pills wired to `data-category` attributes on cards

### 7.2 Menu Search
- Search input above the filter pills
- Client-side JS: filters cards by product name (case-insensitive `includes()`)
- Works in combination with category filter

### 7.3 Today's Special
- New boolean column `is_special` on `products` table (only one active at a time)
- Admin can flag a product as "Today's Special" from products page
- Landing page hero displays the flagged product name and price in a highlight badge

### 7.4 Unread Feedback Badge
- Sidebar badge count from `ContactForm::where('is_read', false)->count()`
- Passed to layout via view composer registered in `AppServiceProvider`

### 7.5 Payment Simulation Fix
- Remove `rand(0, 1)` from `processPayment()`
- All payment methods return `true` (simulated success)
- COD: flash "Order placed! We'll prepare your order." 
- Other methods: flash "Payment received. Your order is confirmed."

---

## 8. Phase 5 — Production Hardening

### 8.1 Form Request Classes
- `App\Http\Requests\StoreOrderRequest` — validates name, email, cart JSON, payment_method
- `App\Http\Requests\StoreProductRequest` / `UpdateProductRequest` — validates name, desc, price, category, img
- Replace all inline `$request->validate()` calls in controllers

### 8.2 Pagination
- Admin orders: `Order::latest()->paginate(15)`
- Admin products: `Product::paginate(15)`
- Admin users: `User::paginate(15)`
- Blade: `{{ $items->links() }}` — styled to match Warm & Artisan palette

### 8.3 Custom Error Pages
- `resources/views/errors/404.blade.php` — "Lost in the coffee aisle" with a `☕` and back-to-home link
- `resources/views/errors/500.blade.php` — "The espresso machine broke" with contact link
- Both extend the customer layout and use the design system

### 8.4 Remove Random Payment Failure
Already covered in Phase 4 (§7.5).

### 8.5 Image Path Normalisation
- Seeder uses `public/images/` paths — these reference `public/images/americano.jpg` etc.
- These are static bundled assets (not uploaded). Keep as-is; document that actual uploaded product images go to `storage/products/` via `Storage::disk('public')`.
- Admin product create/edit: confirm `storage:link` is run, use `asset('storage/' . $product->img)` consistently

### 8.6 Environment Documentation
- Update `.env.example` with all keys: `APP_NAME`, `APP_URL`, `DB_*`, `MAIL_*` (commented out), `SESSION_DRIVER`

### 8.7 Feature Tests (Pest)
- `tests/Feature/MenuTest.php` — menu page loads, products displayed
- `tests/Feature/OrderTest.php` — authenticated user can place a valid order, stock decrements
- `tests/Feature/AdminTest.php` — admin can update order status, non-admin is redirected
- `tests/Feature/AuthTest.php` — login works, unauthenticated redirected to login

---

## 9. What's Out of Scope

- Real payment gateway integration (Stripe, FPX, etc.)
- Email notifications for orders
- Mobile app or PWA
- Multi-tenant / multi-location support
- Customer reviews or ratings
- Discount codes or promotions

---

## 10. Delivery Phases Summary

| Phase | Focus | Key Deliverables |
|-------|-------|-----------------|
| 1 | Foundation | Middleware, route fix, profile fix, success view, desc fix, stock check, git init |
| 2 | Customer UI | Landing page, menu grid, checkout flow, order status, auth pages restyled |
| 3 | Admin UI | Full dashboard, products/orders/users/feedback pages redesigned |
| 4 | Features | Categories, search, today's special, feedback badge, payment fix |
| 5 | Hardening | Form requests, pagination, error pages, image paths, tests |

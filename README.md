# Beanie — Coffee Shop Web Application

A full-stack web application for a fictional coffee shop called *Beanie*. Customers can browse the menu, place orders, and manage their accounts. An admin panel allows staff to manage products, orders, users, and customer feedback.

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Language | PHP 8.2 |
| Framework | Laravel 12 |
| Authentication | Laravel Jetstream + Fortify |
| Frontend | Blade Templates + Tailwind CSS |
| Reactive UI | Livewire 3 |
| Database | SQLite (development) |
| Build Tool | Vite |
| Testing | Pest (PHPUnit) |

---

## Getting Started

### Prerequisites

- PHP >= 8.2
- Composer
- Node.js + npm

### Installation

```bash
# 1. Clone the repository
git clone https://github.com/hakimi-as/Beanie.git
cd Beanie

# 2. Install PHP dependencies
composer install

# 3. Install Node dependencies
npm install

# 4. Copy environment file
cp .env.example .env

# 5. Generate application key
php artisan key:generate

# 6. Run database migrations and seed data
php artisan migrate --seed

# 7. Build frontend assets
npm run build

# 8. Start the development server
php artisan serve
```

The app will be available at `http://localhost:8000`.

### Development (hot reload)

Run these two commands in separate terminals:

```bash
php artisan serve
npm run dev
```

---

## Project Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/              # Admin panel controllers
│   │   │   ├── DashboardController.php
│   │   │   ├── ProductController.php
│   │   │   ├── OrderController.php
│   │   │   ├── UserController.php
│   │   │   └── ContactFormController.php
│   │   ├── Auth/               # Authentication controllers
│   │   ├── CheckoutController.php
│   │   ├── ContactFormController.php
│   │   ├── MenuController.php
│   │   ├── OrderController.php
│   │   └── ProfileController.php
│   ├── Middleware/
│   │   └── AdminMiddleware.php
│   └── Responses/
│       └── CustomLoginResponse.php
├── Models/
│   ├── User.php
│   ├── Product.php
│   ├── Order.php
│   ├── OrderItem.php
│   └── ContactForm.php

resources/views/
├── admin/                      # Admin panel views
├── auth/                       # Login, register, password reset
├── layouts/
│   └── customer.blade.php      # Main customer layout
├── components/                 # Blade components
├── profile/                    # Jetstream profile views
├── checkout/
├── contact/
├── orders/
├── menus.blade.php
├── profile.blade.php
└── welcome.blade.php
```

---

## Database Schema

### `users`
| Column | Type | Notes |
|--------|------|-------|
| id | bigint | PK |
| name | string | |
| email | string | unique |
| password | string | hashed |
| is_admin | boolean | default false |
| profile_photo_path | string | nullable |
| timestamps | | |

### `products`
| Column | Type | Notes |
|--------|------|-------|
| id | bigint | PK |
| name | string | |
| description | text | nullable |
| price | decimal(8,2) | |
| img | string | path or URL |
| quantity | integer | stock level |
| category | string | e.g. Hot, Cold |
| is_special | boolean | Today's Special flag |
| timestamps | | |

### `orders`
| Column | Type | Notes |
|--------|------|-------|
| id | bigint | PK |
| user_id | FK → users | |
| name | string | customer name |
| email | string | |
| payment_method | string | e.g. cod |
| status | string | pending / processing / completed / cancelled |
| cart | json | snapshot at order time |
| timestamps | | |

### `order_items`
| Column | Type | Notes |
|--------|------|-------|
| id | bigint | PK |
| order_id | FK → orders | |
| product_id | FK → products | |
| quantity | integer | |
| price | decimal(8,2) | price at order time |
| timestamps | | |

### `contact_forms`
| Column | Type | Notes |
|--------|------|-------|
| id | bigint | PK |
| name | string | |
| email | string | |
| message | text | |
| is_read | boolean | default false |
| timestamps | | |

---

## Routes

### Public

| Method | URL | Description |
|--------|-----|-------------|
| GET | `/` | Landing page |
| GET | `/menus` | Menu / product listing |
| GET | `/contact` | Contact form |
| GET | `/login` | Login page |
| GET | `/register` | Registration page |
| GET | `/forgot-password` | Password reset request |

### Authenticated (requires login)

| Method | URL | Description |
|--------|-----|-------------|
| GET | `/dashboard` | Redirects by role |
| GET | `/checkout` | Checkout page |
| POST | `/orders` | Place an order |
| GET | `/order/status` | Order history |
| GET | `/profile` | View profile |
| PATCH | `/profile` | Update name / email |
| DELETE | `/profile` | Delete account |
| GET | `/user/profile` | Full Jetstream profile (password, 2FA) |

### Admin (requires `is_admin = true`)

| Method | URL | Description |
|--------|-----|-------------|
| GET | `/admin` | Dashboard |
| GET/POST | `/admin/products` | List / create products |
| GET/PUT/DELETE | `/admin/products/{id}` | View / edit / delete product |
| GET | `/admin/orders` | All orders |
| PUT | `/admin/orders/{id}/status` | Update order status |
| GET | `/admin/users` | All users |
| DELETE | `/admin/users/{id}` | Delete user |
| GET | `/admin/contact_forms` | Customer messages |

---

## Features

### Customer
- Landing page with hero, featured drinks, Today's Special
- Menu with images, prices, categories, add-to-cart
- Cart persisted in `localStorage`
- Checkout with COD payment
- Order history and status tracking
- Contact form
- Profile management (update name/email, change password, delete account)

### Admin Panel
- Dashboard with live pending order and unread message counts
- Product management — create, edit, delete, set stock, mark special, upload images
- Order management — view all orders, update status, delete
- User management — view and delete accounts
- Contact inbox — read and dismiss messages

---

## Default Credentials

Seeded automatically by `php artisan migrate --seed`.

**Admin:**
- Email: `admin@example.com`
- Password: `password123`

---

## Running Tests

```bash
php artisan test
```

**Status:** 94 tests passing, 0 failing

---

## Known Limitations

- Uses SQLite by default — switch to MySQL for production via `.env`
- Email not configured — set `MAIL_*` variables for password reset emails to work
- No payment gateway — COD only, no real payment processing
- Images stored in `public/images/` — use `storage:link` for uploaded images in production

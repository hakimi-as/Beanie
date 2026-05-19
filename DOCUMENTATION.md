# Beanie Coffee Shop — Project Documentation

> This file documents the technical implementation of the Beanie web application.
> Update the sections marked **[UPDATE THIS]** with your group's specific details.

---

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [Tech Stack](#2-tech-stack)
3. [Getting Started](#3-getting-started)
4. [Project Structure](#4-project-structure)
5. [Database Schema](#5-database-schema)
6. [Application Routes](#6-application-routes)
7. [Features](#7-features)
8. [Default Credentials](#8-default-credentials)
9. [Running Tests](#9-running-tests)
10. [Known Limitations](#10-known-limitations)

---

## 1. Project Overview

**Project Name:** Beanie Coffee Shop Web Application

**Description:**
A full-stack web application for a fictional coffee shop called *Beanie*. It allows customers to browse the menu, place orders, and manage their accounts. An admin panel allows staff to manage products, orders, users, and customer feedback.

**Course / Subject:** [UPDATE THIS — e.g. Web Application Development]

**Group Name:** [UPDATE THIS]

**Group Members:**

| Name | Student ID | Role |
|------|------------|------|
| [UPDATE THIS] | [UPDATE THIS] | [e.g. Frontend, Backend, Full-stack] |
| [UPDATE THIS] | [UPDATE THIS] | |
| [UPDATE THIS] | [UPDATE THIS] | |

**GitHub Repository:** [UPDATE THIS — paste URL here]

---

## 2. Tech Stack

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

## 3. Getting Started

### Prerequisites

- PHP >= 8.2
- Composer
- Node.js + npm

### Installation

```bash
# 1. Clone the repository
git clone [YOUR_GITHUB_URL]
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

## 4. Project Structure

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
│   │   └── AdminMiddleware.php  # Restricts /admin to is_admin users
│   └── Responses/
│       └── CustomLoginResponse.php
├── Models/
│   ├── User.php
│   ├── Product.php
│   ├── Order.php
│   ├── OrderItem.php
│   └── ContactForm.php
└── Providers/
    ├── AppServiceProvider.php
    └── FortifyServiceProvider.php

resources/views/
├── admin/                      # Admin panel views
│   ├── layouts/admin.blade.php
│   ├── dashboard.blade.php
│   ├── products/
│   ├── orders/
│   ├── users/
│   └── contact_forms/
├── auth/                       # Login, register, password reset views
├── layouts/
│   └── customer.blade.php      # Main layout for customer-facing pages
├── components/                 # Blade components (Jetstream/Breeze style)
├── profile/                    # Jetstream profile management views
├── checkout/
├── contact/
├── orders/
├── menus.blade.php
├── profile.blade.php           # Customer profile page
└── welcome.blade.php           # Landing page

database/
├── migrations/                 # All database migrations
└── seeders/
    ├── DatabaseSeeder.php
    ├── AdminUserSeeder.php
    └── ProductSeeder.php

public/
└── images/                     # Product images (local)

tests/
├── Unit/
└── Feature/                    # 94 feature tests
```

---

## 5. Database Schema

### `users`
| Column | Type | Notes |
|--------|------|-------|
| id | bigint (PK) | |
| name | string | |
| email | string (unique) | |
| password | string (hashed) | |
| is_admin | boolean | default false |
| profile_photo_path | string (nullable) | |
| email_verified_at | timestamp (nullable) | |
| two_factor_secret | text (nullable) | |
| two_factor_recovery_codes | text (nullable) | |
| remember_token | string (nullable) | |
| timestamps | | created_at, updated_at |

### `products`
| Column | Type | Notes |
|--------|------|-------|
| id | bigint (PK) | |
| name | string | |
| description | text (nullable) | |
| price | decimal(8,2) | |
| img | string (nullable) | Path or URL |
| quantity | integer | Stock level |
| category | string (nullable) | e.g. Hot, Cold, Special |
| is_special | boolean | Featured "Today's Special" |
| timestamps | | |

### `orders`
| Column | Type | Notes |
|--------|------|-------|
| id | bigint (PK) | |
| user_id | FK → users | |
| name | string | Customer name |
| email | string | |
| payment_method | string | e.g. cod, card |
| status | string | pending / processing / completed / cancelled |
| cart | json | Cart snapshot at time of order |
| timestamps | | |

### `order_items`
| Column | Type | Notes |
|--------|------|-------|
| id | bigint (PK) | |
| order_id | FK → orders | |
| product_id | FK → products | |
| quantity | integer | |
| price | decimal(8,2) | Price at time of order |
| timestamps | | |

### `contact_forms`
| Column | Type | Notes |
|--------|------|-------|
| id | bigint (PK) | |
| name | string | |
| email | string | |
| message | text | |
| is_read | boolean | default false |
| timestamps | | |

---

## 6. Application Routes

### Public Routes

| Method | URL | Description |
|--------|-----|-------------|
| GET | `/` | Landing page (featured products, hero) |
| GET | `/menus` | Full menu / product listing |
| GET | `/contact` | Contact form page |
| POST | `/contact` | Submit contact form |
| GET | `/login` | Login page |
| POST | `/login` | Authenticate user |
| GET | `/register` | Registration page |
| POST | `/register` | Create new account |
| GET | `/forgot-password` | Request password reset |
| POST | `/forgot-password` | Send reset email |
| GET | `/reset-password/{token}` | Reset password form |
| POST | `/reset-password` | Save new password |

### Authenticated Customer Routes (require login)

| Method | URL | Description |
|--------|-----|-------------|
| GET | `/dashboard` | Redirects to `/admin` or `/` based on role |
| GET | `/checkout` | Checkout page |
| POST | `/orders` | Place an order |
| GET | `/order/status` | View own order history |
| GET | `/order/success` | Order success page |
| GET | `/profile` | View profile |
| PATCH | `/profile` | Update name / email |
| DELETE | `/profile` | Delete account |
| GET | `/user/profile` | Full Jetstream profile (password, 2FA, sessions) |

### Admin Routes (require login + `is_admin = true`)

| Method | URL | Description |
|--------|-----|-------------|
| GET | `/admin` | Admin dashboard |
| GET/POST | `/admin/products` | List / create products |
| GET/PUT/DELETE | `/admin/products/{id}` | View / edit / delete product |
| GET | `/admin/orders` | List all orders |
| PUT | `/admin/orders/{id}/status` | Update order status |
| DELETE | `/admin/orders/{id}` | Delete order |
| GET | `/admin/users` | List all users |
| DELETE | `/admin/users/{id}` | Delete user |
| GET | `/admin/contact_forms` | View customer messages |
| POST | `/admin/contact_forms/{id}/mark-read` | Mark message as read |
| DELETE | `/admin/contact_forms/{id}` | Delete message |

---

## 7. Features

### Customer-Facing

- **Landing page** — Hero section, featured drinks, Today's Special, brand story
- **Menu page** — All products with images, prices, categories, add-to-cart
- **Shopping cart** — Persisted in `localStorage`, updates navbar badge
- **Checkout** — Name, email, payment method (COD), submits order
- **Order tracking** — View personal order history with status
- **Contact form** — Send a message to the café
- **User profile** — View/edit name and email, delete account
- **Authentication** — Register, login, logout, password reset, 2FA support

### Admin Panel

- **Dashboard** — Live counts of pending orders and unread messages
- **Product management** — Create, edit, delete products; update stock quantity; mark "Today's Special"; upload product images
- **Order management** — View all orders, update status (pending → processing → completed / cancelled), delete orders
- **User management** — View all users, delete accounts
- **Contact inbox** — Read and dismiss customer messages

---

## 8. Default Credentials

> These are seeded automatically by `php artisan migrate --seed`.

**Admin account:**
- Email: `admin@example.com`
- Password: `password123`

**Test customer account** (created by `DatabaseSeeder` if applicable):
- [UPDATE THIS if you seed a test user]

---

## 9. Running Tests

```bash
# Run all tests
php artisan test

# Run a specific test file
php artisan test --filter=LoginRedirectTest

# Run with coverage (requires Xdebug)
php artisan test --coverage
```

**Current status:** 94 tests passing, 0 failing, 7 skipped (disabled features)

Test categories:
- Authentication (login, logout, register, password reset)
- Admin access control (middleware, role checks)
- Product and order management
- Contact form submission
- Profile management

---

## 10. Known Limitations

- **SQLite in development** — The app uses SQLite by default. For production, switch `DB_CONNECTION` to `mysql` in `.env` and update credentials.
- **Email not configured** — Password reset emails require a real mail driver. Set `MAIL_*` variables in `.env` for this to work.
- **No payment gateway** — Orders use Cash on Delivery (COD) only. No real payment processing is implemented.
- **Images stored locally** — Product images are in `public/images/`. In production, use `php artisan storage:link` and store uploads in `storage/app/public/`.
- **No real-time updates** — Order status changes are not pushed to customers in real time (no WebSockets).

---

*Last updated: May 2026*

# Bitezyy — Project Notes

A simple online food ordering system built with **HTML, CSS, JavaScript, PHP 8 and MySQL** on **XAMPP**.

## Quick Start

1. Start Apache + MySQL in XAMPP.
2. The project is linked at `C:\xampp\htdocs\bitezyy` (junction) and the `bitezyy` database is created from `database/schema.sql`.
3. Open http://localhost/bitezyy

## Demo Logins

| Role     | Email                | Password |
|----------|----------------------|----------|
| Admin    | admin@bitezyy.com    | password |
| Customer | customer@bitezyy.com | password |

## Ordering Flow

Cart (session) → Checkout (delivery details) → Cash on Delivery → Order placed (status `pending`) → Tracking in **My Orders**.

## Order Statuses

`pending` → `preparing` → `out_for_delivery` → `delivered`, plus `cancelled`.

Statuses are updated by admins in `admin/orders.php`.

## Key Files

- `config.php` — env loading, constants, auth/cart helpers
- `includes/db.php` — mysqli helpers (`dbQuery`, `dbInsert`)
- `pages/foods.php` — browse + search + category filter
- `pages/checkout.php` — creates the order and order items
- `admin/foods.php` — food CRUD
- `admin/categories.php` — category CRUD
- `admin/orders.php` — order management
- `database/schema.sql` — schema + seed data

No payment gateway is integrated; Cash on Delivery only.

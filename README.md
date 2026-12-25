# Bitezyy — Online Food Ordering System

A simple, complete food ordering web app built with **HTML, CSS, JavaScript, PHP and MySQL** for **XAMPP**. Browse nearby restaurants, search dishes, manage a cart, check out with **Cash on Delivery**, and track your orders. Admins get a dashboard with full CRUD for categories, foods, restaurants, and order management.

## Features

- **Nearby restaurants** — browse restaurants with location, phone and menus
- **User registration and login** — secure password hashing and sessions
- **Change password** — logged-in customers can update their password
- **Forgot password** — expiring reset links let customers recover their account
- **Food browsing and searching** — search by dish, description or restaurant; filter by category
- **Food category management** — admins create, edit and delete categories with icons
- **Shopping cart** — session-based cart with quantity updates and live totals
- **Checkout and order placement** — delivery details + Cash on Delivery
- **Cash on Delivery** — the only payment method; no payment gateway
- **Order history and tracking** — status timeline: Pending → Preparing → On the Way → Delivered
- **Delivery confirmation** — customers can confirm receipt once an admin marks an order as "On the Way"
- **Admin dashboard** — revenue, orders, customers, foods, categories and restaurant stats
- **Food CRUD operations** — add, edit, delete and toggle availability
- **Order management** — view order details, items and update status
- **Restaurant management** — manage restaurants and their locations

## Tech Stack

| Layer     | Technology              |
|-----------|-------------------------|
| Frontend  | HTML5, CSS3, JavaScript |
| Backend   | PHP 8.x                 |
| Database  | MySQL (XAMPP)           |
| Server    | Apache (XAMPP)          |
| Fonts     | Poppins (self-hosted in `assets/vendor/poppins`) |
| Icons     | Font Awesome 6.4 (self-hosted in `assets/vendor/fontawesome`) |
| Images    | Bundled locally in `assets/images` |

## Project Structure

```
bitezyy/
├── admin/              # Admin panel
│   ├── index.php       # Dashboard
│   ├── categories.php  # Category CRUD
│   ├── foods.php       # Food CRUD
│   ├── restaurants.php # Restaurant CRUD
│   ├── orders.php      # Order management
│   ├── order-table.php # Admin order table partial
│   └── sidebar.php     # Shared admin sidebar
├── api/                # AJAX endpoints
│   ├── add-to-cart.php
│   ├── update-cart.php
│   ├── remove-from-cart.php
│   ├── get-cart-count.php
│   └── delete-item.php
├── assets/
│   ├── css/style.css
│   ├── js/script.js
│   ├── images/         # Local hero, food and restaurant images
│   └── vendor/         # Self-hosted Poppins fonts and Font Awesome 6.4
├── database/
│   └── schema.sql      # Schema + demo data
├── includes/
│   ├── db.php          # DB connection and query helpers
│   ├── header.php
│   ├── footer.php
│   └── order-card.php  # Customer order card partial
├── pages/
│   ├── login.php
│   ├── signup.php
│   ├── logout.php
│   ├── forgot-password.php
│   ├── reset-password.php
│   ├── change-password.php
│   ├── restaurants.php
│   ├── restaurant.php
│   ├── foods.php
│   ├── cart.php
│   ├── checkout.php
│   └── orders.php
├── config.php
├── index.php
├── .env.example
└── .htaccess
```

## Setup (XAMPP)

1. **Install XAMPP** — https://www.apachefriends.org
2. **Place the project** in `C:\xampp\htdocs\bitezyy` (or create a junction pointing to this folder).
3. **Start Apache & MySQL** from the XAMPP Control Panel.
4. **Import the database** — open `http://localhost/phpmyadmin`, create/select `bitezyy`, and import `database/schema.sql` (or run `mysql -u root < database/schema.sql`).
5. **Configure environment** — copy `.env.example` to `.env` and adjust credentials if needed (default: root with no password).
6. **Open the app** — http://localhost/bitezyy

All images, fonts and icons are bundled locally, so the app works without an internet connection. Dates are shown in Nepal time (`Asia/Kathmandu`), matching the MySQL session timezone set by the app.

## Default Logins

| Role     | Email                  | Password |
|----------|------------------------|----------|
| Admin    | admin@bitezyy.com      | password |
| Customer | customer@bitezyy.com   | password |

## Known Limitations

- **Cash on Delivery only** — no online payment gateway is integrated.
- **Demo password reset** — email delivery is not configured, so the reset link is shown on screen after submitting the email address. In a real deployment the link would only be sent privately by email.
- **One cart, many restaurants** — a single order can contain dishes from more than one restaurant.
- **Customers are not managed in the admin panel** — the dashboard shows customer counts, but there is no customer CRUD screen.

## License

MIT

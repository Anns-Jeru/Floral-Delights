# 🌸 Floral Delights

Full-stack e-commerce site for floral arrangements, built with PHP (PDO), HTML, CSS and JavaScript:
PHP session-based authentication, a database-driven product catalogue, a server-side cart, and a complete
order-management workflow for customers and the shop admin.

## Run it (2 minutes)

Requirements: PHP 8.0+ with the `pdo_sqlite` extension (enabled by default in most installs).

```bash
cd floral-delights
php -S localhost:8000 router.php
```
Open <http://localhost:8000>. The database (SQLite) and sample products are created automatically on first load.

**Admin login:** `admin@floraldelights.com` / `Admin@123`  → change the password in `config.php`
*before* the first run (or update it in the database afterwards). Customers register themselves.

### XAMPP / Apache
Copy the folder into `htdocs/`, open `http://localhost/floral-delights/`. (`.htaccess` files protect private folders.)

### MySQL instead of SQLite
Create an empty database, then edit `config.php`: set `'driver' => 'mysql'` and the host/name/user/pass.
Tables and sample data are created on first load.

## Features

| Area | What it does |
|---|---|
| Authentication | Register / login / logout with `password_hash`, session ID regeneration on login, CSRF tokens on every form, login throttling (5 failures → 1-minute lock), roles: `customer` and `admin` |
| Catalogue | Products come from the database (name, description, price, image, stock, visibility); out-of-stock and low-stock labels |
| Cart | Stored in the PHP session; add / change quantity / remove / clear; quantities capped at available stock; prices always read from the database |
| Checkout | Login required; server-side validation (phone, PIN, state…); delivery speed + payment choice; totals computed on the server; stock reserved inside a DB transaction |
| Customer orders | "My Orders" list, order detail with status timeline, cancel while still *Pending* (stock is returned) |
| Order workflow | `Pending → Confirmed → Out for delivery → Delivered`, with `Cancelled` allowed from Pending/Confirmed. Illegal jumps are rejected. Every change is logged with who/when/note |
| Admin panel (`/admin`) | Dashboard (counts, revenue, low-stock), order list with filters/search, order detail + status updates with notes, product add/edit/hide/delete with image upload, customer feedback inbox |

## Project layout
```
index.php  cart.php  checkout.php  order.php  orders.php  order_success.php
login.php  register.php  logout.php  contact.php
admin/     index.php  orders.php  order.php  products.php  product_edit.php  messages.php
includes/  bootstrap.php  db.php  auth.php  cart.php  orders.php  helpers.php  header/footer/admin_nav
css/ js/ images/   config.php   router.php   storage/ (SQLite file lives here)
```

## Security notes
- Prepared statements everywhere (no SQL injection); all output HTML-escaped (no XSS).
- CSRF token on every POST; session cookie is HttpOnly + SameSite=Lax.
- Customers can only see their own orders; `/admin` requires the admin role.
- Image uploads are checked by real MIME type, size-limited, renamed randomly, and PHP execution is blocked in `images/uploads`.
- `storage/`, `includes/` and `config.php` are blocked from direct web access (`router.php` for the dev server, `.htaccess` for Apache).

## Known limits (honest list)
- **Payments are simulated.** Card/UPI orders are marked "Paid" without charging anything and no card data is collected.
  Integrate a gateway (e.g. Razorpay) in `checkout.php` before real use. "Refund due" is only a flag.
- No emails are sent (order confirmation, status updates) and no password-reset flow.
- Prices are whole rupees; the cart is lost on logout.
- Serve over HTTPS in production.

# Ranna Bari (রান্নাবাড়ি)

A complete local food & home-cook delivery platform for Bengali home kitchens and neighbourhood restaurants. Customers discover kitchens near them, order daily menus, request advance dishes, follow live delivery, and subscribe to daily tiffins. Cooks, restaurants, delivery partners and admins each get a tailored dashboard.

Built with **Laravel 13**, **MySQL/MariaDB**, **Blade + Bootstrap 5**, and **Pusher Channels** — no React/Vue, no build step, no Redis, and no Docker required. It is designed to run on ordinary shared hosting.

---

## Feature overview

### Customers
- Browse verified home cooks and restaurants within their service radius (Haversine distance, OpenStreetMap + Leaflet).
- Daily menus by meal period (breakfast / lunch / dinner), with live stock remaining.
- Session cart, single-kitchen checkout, Cash or UPI payment.
- Order timeline, invoice-style totals, delivery tracking map, 20-second polling fallback.
- Advance food requests (default 12-hour lead time, configurable).
- Meal subscriptions: pause, resume, skip a meal, cancel.
- Reviews after delivery only, support tickets with threaded replies, saved addresses.

### Home cooks & restaurants
- Kitchen/restaurant profile, service radius, availability and verification status.
- Publish menus and add dishes from the shared Bengali food catalogue.
- Accept / progress orders through the allowed status machine.
- Accept, counter-price or reject advance food requests.
- Earnings dashboard (Chart.js) backed by the immutable ledger.
- Leave requests; admins can assign replacement cooks.

### Delivery partners
- Availability toggle and GPS location sharing.
- Offered / active assignments, accept → pickup → complete.
- Live location log used by customer tracking and admin maps.
- Delivery earnings and settlement history.

### Administrators
- Platform dashboard with revenue/order charts.
- User and provider management, provider verification.
- Order monitoring and delivery assignment.
- Subscription overview and meal generation.
- Leave approval and replacement-cook assignment.
- Payment verification, refunds, ledger view, settlements.
- Support ticket queue, FAQ management, platform settings.

---

## Tech stack

| Layer | Choice |
| --- | --- |
| Backend | PHP 8.3+, Laravel 13 |
| Database | MySQL 8 / MariaDB 10.4+ |
| Views | Blade + Bootstrap 5 + Bootstrap Icons |
| JavaScript | Vanilla JS + Fetch (no bundler) |
| Realtime | Pusher Channels + Laravel Echo + pusher-js |
| Maps | OpenStreetMap + Leaflet (OSRM optional for routing) |
| Charts | Chart.js |
| Tests | PHPUnit 12 (55 feature tests) |

Frontend assets (Bootstrap, Leaflet, Pusher, Chart.js, Google Fonts) are loaded from CDNs, so there is no `npm install` or `npm run build` step.

---

## Requirements

- PHP **8.3+** with PDO MySQL, mbstring, openssl, fileinfo, curl
- Composer 2
- MySQL 8 or MariaDB 10.4+
- A web server (Apache/Nginx) or `php artisan serve` for local use

---

## Installation

```bash
# 1. Install PHP dependencies
composer install

# 2. Create the environment file and application key
cp .env.example .env
php artisan key:generate

# 3. Create a MySQL database (example uses the mysql client)
mysql -u root -p -e "CREATE DATABASE ranna_bari CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Edit `.env` and set your database credentials:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ranna_bari
DB_USERNAME=root
DB_PASSWORD=
```

Then run the migrations and demo seed data:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Open <http://localhost:8000>.

> On Windows PowerShell, use `Copy-Item .env.example .env` instead of `cp`.
> The app defaults to `Asia/Kolkata` and database-backed sessions, cache and queue.

### Demo data

The seeders create a realistic Kolkata marketplace: 15 users, 8 food categories, 33 dishes, 48 published menus, 12 orders in different states, 3 subscriptions, 3 leaves, 4 support tickets, reviews, settlements and a populated ledger.

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@rannabari.test` | `password` |
| Customer | `ayesha@example.com` | `password` |
| Home cook | `anjali@example.com` | `password` |
| Restaurant | `sonartori@example.com` | `password` |
| Delivery partner | `bikash@example.com` | `password` |

Additional cook accounts: `sharmila@example.com`, `rukmini@example.com`, `madhabi@example.com` (unverified).
Additional customers: `sourav@example.com`, `priyanka@example.com`, `rittika@example.com`, `imran@example.com`.

---

## Realtime tracking (Pusher)

Out of the box `BROADCAST_CONNECTION=log`, so the app works without external services and customer tracking falls back to polling `/api/orders/{order}/tracking` every 20 seconds.

To enable websockets:

```dotenv
BROADCAST_CONNECTION=pusher
PUSHER_APP_ID=your-app-id
PUSHER_APP_KEY=your-key
PUSHER_APP_SECRET=your-secret
PUSHER_APP_CLUSTER=ap2
PUSHER_SCHEME=https
```

Then install the Pusher PHP SDK on the server:

```bash
composer require pusher/pusher-php-server
php artisan config:clear
```

All browser subscriptions are **private channels** authorised in `routes/channels.php`:

- `private-order.{orderId}` — customer, assigned provider, assigned partner, admin
- `private-user.{userId}` — the signed-in user only

Verify channel authorization is enabled in your Pusher app settings.

---

## Scheduled tasks (shared hosting)

The scheduler generates any missing subscription meals each morning. Add **one** cron entry:

```cron
* * * * * cd /path/to/ranna-bari && php artisan schedule:run >> /dev/null 2>&1
```

Manual run:

```bash
php artisan ranna:generate-meals
```

Also run a queue worker if you switch `QUEUE_CONNECTION` away from `sync`/`database` semantics; the default database queue is processed by:

```bash
php artisan queue:work --tries=3
```

---

## Tests

```bash
php artisan test
```

The suite runs against in-memory SQLite and covers authentication/roles, cart rules, server-side order totals, service-radius enforcement, stock reservation, the status machine, delivery lifecycle, subscription meals/pause/skip, UPI verification, refund ledger entries, tracking authorization and review rules.

---

## Financial model

- Totals are always recalculated from menu prices on the server; client-submitted totals are ignored.
- Cash orders are marked paid when delivered; UPI payments require manual admin verification.
- `financial_ledger_entries` is append-only. Refunds and settlement payouts are recorded as **compensating entries**, never by editing or deleting history.
- Every delivered order writes provider earning, platform commission, delivery charge and platform service fee lines.
- Provider earnings and delivery earnings are queries over the ledger, so dashboards and settlements always reconcile.

---

## Project structure

```
app/
  Enums?            -> app/Support/Enums (roles, statuses, ledger types)
  Http/Controllers  -> Public, Customer, Provider, Delivery, Admin
  Models            -> 30+ Eloquent models
  Services          -> OrderService, PaymentService, LedgerService,
                       SubscriptionService, DeliveryService, CartService,
                       LocationService, MenuService, ReviewService, FoodRequestService
  Events            -> private-channel broadcast events
database/
  migrations        -> 9 grouped schema files
  seeders           -> settings, catalogue, users, demo activity
resources/views/    -> Blade layouts, partials, components, role dashboards
public/assets/      -> hand-written CSS and JS (no build step)
routes/
  web.php           -> all HTTP routes
  channels.php      -> private channel authorization
  console.php       -> scheduler + ranna:generate-meals
tests/Feature       -> end-to-end feature tests
```

See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) for the schema, status machine, ledger design and security notes.

---

## Shared-hosting checklist

1. Point the document root at `public/` (or use the included rewrite instructions for your host).
2. Set `APP_ENV=production`, `APP_DEBUG=false`, and a strong `APP_KEY`.
3. Run `php artisan migrate --force`, `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`.
4. Give `storage/` and `bootstrap/cache/` write permission to the web user.
5. Add the scheduler cron entry above.
6. Serve over **HTTPS** — browser geolocation (customer discovery and delivery GPS) requires a secure context, except on `localhost`.

### Known limitations

- UPI is intentionally manual: customers submit a transaction reference and an admin verifies it.
- Browser GPS accuracy depends on the device and permission; users can always type an address or pick a point on the map.
- Refunds are recorded in the app; actual money movement happens through your payment provider/bank.
- The app does not integrate a SMS/email provider by default (`MAIL_MAILER=log`); configure SMTP in `.env` for production notifications.

---

## License

Released under the MIT License. Brand name and demo content are for demonstration purposes.

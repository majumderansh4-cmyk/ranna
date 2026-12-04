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
| Tests | PHPUnit 12 (85 feature tests) |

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

## REST API (for a future mobile app / SPA)

A versioned JSON API lives alongside the Blade admin panel and customer web UI, sharing the **same models, services and database** — one install, one `composer install`, one database. It is served at `/api/v1/*`.

Authentication is a simple, dependency-free **bearer token** stored in the `users.api_token` column. Send it as `Authorization: Bearer <token>` (or `?api_token=`). Register or log in to receive a token.

All responses use a consistent envelope:

```json
{ "success": true, "message": "OK", "data": { } }
```

Paginated endpoints return `data` plus `meta` (`current_page`, `last_page`, `per_page`, `total`).

### Endpoints

| Method | Endpoint | Auth | Purpose |
| --- | --- | --- | --- |
| POST | `/api/v1/auth/register` | — | Create account, returns `api_token` |
| POST | `/api/v1/auth/login` | — | Log in, returns `api_token` |
| GET | `/api/v1/auth/me` | token | Current user |
| POST | `/api/v1/auth/logout` | token | Revoke the current token |
| GET | `/api/v1/providers` | — | Nearby verified providers (`?lat=&lng=&type=`) |
| GET | `/api/v1/providers/{provider}` | — | Provider detail + upcoming menus |
| GET | `/api/v1/menus` | — | Published menus (`?provider_id=&meal_period=`) |
| GET | `/api/v1/menus/{menu}` | — | Menu detail with items |
| GET | `/api/v1/subscription-plans` | — | Active subscription plans |
| GET | `/api/v1/faqs` | — | Public FAQ categories |
| GET | `/api/v1/customer/profile` | token | Customer profile + saved addresses |
| PUT | `/api/v1/customer/profile` | token | Update name / phone / dietary preferences |
| GET/POST | `/api/v1/customer/addresses` | token | List / add delivery addresses |
| PUT/DELETE | `/api/v1/customer/addresses/{address}` | token | Edit / remove an address |
| POST | `/api/v1/customer/addresses/{address}/default` | token | Make an address the default |
| GET | `/api/v1/customer/orders` | token | Customer's orders (paginated) |
| POST | `/api/v1/customer/orders` | token | Place an order (totals computed server-side) |
| GET | `/api/v1/customer/orders/{order}` | token | Order detail + timeline |
| POST | `/api/v1/customer/orders/{order}/cancel` | token | Cancel an eligible order |
| GET | `/api/v1/customer/orders/{order}/tracking` | token | Live tracking payload |
| GET/POST | `/api/v1/customer/subscriptions` | token | List / create subscriptions |
| GET | `/api/v1/customer/subscriptions/{subscription}` | token | Subscription detail + meals |
| POST | `/api/v1/customer/subscriptions/{subscription}/pause` | token | Pause meals in a date range |
| POST | `/api/v1/customer/subscriptions/{subscription}/resume` | token | Resume a paused subscription |
| POST | `/api/v1/customer/subscriptions/{subscription}/cancel` | token | Cancel a subscription |
| POST | `/api/v1/customer/subscriptions/meals/{meal}/skip` | token | Skip a single scheduled meal |
| GET/POST | `/api/v1/customer/support` | token | List / open support tickets |
| GET | `/api/v1/customer/support/{ticket}` | token | Ticket thread |
| POST | `/api/v1/customer/support/{ticket}/reply` | token | Reply to a ticket |
| GET | `/api/v1/delivery/assignments` | token | Delivery partner's assignments |
| POST | `/api/v1/delivery/assignments/{assignment}/accept` | token | Accept an offer |
| POST | `/api/v1/delivery/assignments/{assignment}/pickup` | token | Confirm pickup |
| POST | `/api/v1/delivery/assignments/{assignment}/complete` | token | Complete delivery |
| POST | `/api/v1/delivery/assignments/{assignment}/location` | token | Push GPS coordinates |
| GET | `/api/v1/delivery/earnings` | token | Earnings summary |

### Provider endpoints (home cook / restaurant)

All require `api.role:cook,restaurant`.

| Method | Endpoint | Purpose |
| --- | --- | --- |
| GET | `/api/v1/provider/dashboard` | KPIs: earnings, pending orders, chart |
| GET/PUT | `/api/v1/provider/profile` | View / update kitchen or restaurant profile |
| GET/POST | `/api/v1/provider/menus` | List / create daily menus |
| GET/PUT | `/api/v1/provider/menus/{menu}` | View / update a menu |
| POST | `/api/v1/provider/menus/{menu}/publish` | Toggle publish |
| POST | `/api/v1/provider/menus/{menu}/items` | Add a dish |
| DELETE | `/api/v1/provider/menus/{menu}/items/{item}` | Remove a dish |
| GET | `/api/v1/provider/orders` | Orders (`?status=active|completed|cancelled`) |
| GET | `/api/v1/provider/orders/{order}` | Order detail |
| POST | `/api/v1/provider/orders/{order}/{accept,preparing,ready,reject,cancel}` | Advance the order |
| GET | `/api/v1/provider/food-requests` | Assigned + open advance requests |
| POST | `/api/v1/provider/food-requests/{foodRequest}/{accept,propose,reject}` | Respond to a request |
| GET | `/api/v1/provider/earnings` | Earnings ledger, chart, settlements |
| GET/POST | `/api/v1/provider/leaves` | Cook leave requests (cook only) |

### Admin endpoints

All require `api.role:admin`.

| Method | Endpoint | Purpose |
| --- | --- | --- |
| GET | `/api/v1/admin/dashboard` | Platform KPIs, chart, top providers |
| GET | `/api/v1/admin/users` · `/users/{user}` | List / inspect users |
| PATCH | `/api/v1/admin/users/{user}/status` | Set active / pending / suspended |
| GET | `/api/v1/admin/providers` | List providers (`?verified=pending|verified`) |
| POST | `/api/v1/admin/providers/{user}/verify` | Toggle provider verification |
| GET | `/api/v1/admin/orders` · `/orders/{order}` | Monitor orders |
| POST | `/api/v1/admin/orders/{order}/assign` | Assign a delivery partner |
| GET | `/api/v1/admin/payments` | List payments |
| POST | `/api/v1/admin/payments/{payment}/verify` | Verify a UPI payment |
| POST | `/api/v1/admin/payments/{payment}/refund` | Record a refund (compensating entry) |
| GET | `/api/v1/admin/ledger` | Immutable financial ledger |
| GET/POST | `/api/v1/admin/settlements` | List / create settlements |
| POST | `/api/v1/admin/settlements/{settlement}/pay` | Mark settlement paid |
| GET | `/api/v1/admin/subscriptions` | Subscription overview |
| POST | `/api/v1/admin/subscriptions/generate-meals` | Generate due meals |
| GET | `/api/v1/admin/leaves` | Cook leave queue |
| POST | `/api/v1/admin/leaves/{leave}/{approve,reject,assign}` | Review / assign replacement |
| GET | `/api/v1/admin/support` · `/{ticket}` | Support queue / thread |
| POST | `/api/v1/admin/support/{ticket}/reply` | Reply to a ticket |
| PATCH | `/api/v1/admin/support/{ticket}/status` | Update ticket status |
| GET/POST/PUT/DELETE | `/api/v1/admin/faqs` (+ `/categories`) | Manage FAQs |
| GET/PUT | `/api/v1/admin/settings` | Platform settings |

Role guards return **403** when a token belongs to the wrong role, and **401** when no token is supplied.

### Example

```bash
# 1. Register / log in
curl -s -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"ayesha@example.com","password":"password"}'

# 2. Use the returned api_token
curl -s http://localhost:8000/api/v1/customer/orders \
  -H "Authorization: Bearer <api_token>" -H "Accept: application/json"
```

Ownership is enforced on every customer/delivery endpoint (403 on mismatch), and order totals are always recalculated on the server — client-supplied totals are ignored, exactly like the web checkout.

---

## Tests

```bash
php artisan test
```

The suite has **85 feature tests** running against in-memory SQLite.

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

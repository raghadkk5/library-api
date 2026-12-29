# Library API (Laravel 12 + Sanctum)

REST API for the book borrowing app (merged project).

- **Zakia:** users and auth, orders, stock, Arabic/English support.
- **Raghad:** categories, books, search, favorites, notifications, reports.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
# SQLite is the default: create the file once. For MySQL, edit the DB_* lines in .env instead.
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link        # needed to serve profile pictures
php artisan serve
php artisan test                # run the automated tests
```

Demo accounts (created by the seeder):

| Role | Phone | Password |
|---|---|---|
| Admin | 0900000001 | admin1234 |
| Borrower | 0900000002 | user1234 |

A ready SQL file is in `docs/library.sql` and the Postman collection in `docs/Library-API-Zakia.postman_collection.json`.

## Language

Send `Accept-Language: ar` or `en` (default `en`). Response messages and validation errors are translated (`lang/ar`, `lang/en`).

## Endpoints

Send `Accept: application/json` and, after login, `Authorization: Bearer <token>`.

| Method | URL | Who | What |
|---|---|---|---|
| POST | /api/register | public | Register with phone number, returns token |
| POST | /api/login | public | Login (admin or borrower) |
| POST | /api/logout | any user | Delete the current token |
| GET | /api/profile | any user | Show profile |
| POST | /api/profile | any user | Update profile (form-data, `avatar` image) |
| POST | /api/orders | borrower | Create an order with several books |
| GET | /api/orders | borrower | My orders (`?status=preparing\|shipped\|received`) |
| GET | /api/orders/{id} | borrower | My order details |
| PATCH | /api/orders/{id}/receive | borrower | Confirm the order was received (after shipped) |
| GET | /api/admin/orders | admin | All orders (`?status=` filter) |
| GET | /api/admin/orders/{id} | admin | Order details |
| PATCH | /api/admin/orders/{id}/status | admin | Move status: preparing → shipped → received |
| PATCH | /api/admin/orders/{id}/payment-status | admin | `unpaid` or `paid` |

### Raghad's endpoints (all need a login; the ones marked admin need an admin account)

| Method | URL | Who | What |
|---|---|---|---|
| GET | /api/categories, /api/categories/{id} | any user | Categories |
| GET | /api/books, /api/books/{id} | any user | Books (`?search=`, `?category_id=`, `?available=1`) |
| GET | /api/favorites | any user | My favorites |
| POST | /api/favorites/{book}/toggle | any user | Add or remove a favorite |
| GET | /api/notifications | any user | My notifications |
| PATCH | /api/notifications/{id}/mark-as-read | any user | Mark as read |
| POST/PUT/DELETE | /api/admin/categories, /api/admin/books | admin | Manage categories and books |
| GET | /api/reports/orders, /api/reports/borrowed-books | admin | Reports (`from_date`, `to_date`) |

## Response format

Every response (success or error) has the same shape, thanks to `ApiResponseTrait`:

```json
{ "status": true,  "message": "Done successfully.", "data": { } }
{ "status": false, "message": "First error message", "errors": { } }
```

Request/response examples for the order and account endpoints are saved inside the Postman collection.

## Order rules

- Prices are read from the `books` table, never from the request; each item stores the price at order time (`unit_price`).
- Creating an order checks that the quantities are available but does **not** deduct stock.
- Stock is deducted automatically when the status becomes `shipped` (`OrderStatusService`), with `lockForUpdate()` and the `stock_deducted` flag so it can never happen twice.
- Status only moves forward, one step at a time.

## How the two parts are connected

- Creating an order calls `NotificationService::notifyAdminNewOrder()` so the library owner gets a notification.
- `books.quantity` and `books.price` (Raghad's table) are what the order code uses for stock and prices.
- `AdminMiddleware` protects every admin route, including Raghad's book, category and report routes.

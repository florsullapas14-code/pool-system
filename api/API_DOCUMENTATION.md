# MARIDEN RESORT MANAGEMENT SYSTEM API

Base URL: `/api` (for example, `http://localhost/Mariden_Backup/Pool/api`). All responses use JSON. Send JSON bodies with `Content-Type: application/json`. The API reuses `php/db_connect.php`, which connects to `pool_db` in this project. Authentication reuses the signed-in PHP session from the existing application; send its session cookie with requests. Admin-only operations require an `admin`/`administrator` session. Passwords and payment credentials are never returned or stored by these endpoints.

Successful collection responses generally use `{"data":[...]}`; individual records use `{"data":{...}}`. Errors use `{"error":"..."}`. Status codes: 200 success, 201 created, 400 malformed input, 401 not signed in, 403 forbidden, 404 missing resource, 405 unsupported method, 409 conflict, 422 validation error, 500 server/database failure.

## Endpoints

### Rooms

| Method | Endpoint | Access | Parameters |
|---|---|---|---|
| GET | `/api/rooms` | Public | Optional `category` query |
| GET | `/api/rooms?id=1` | Public | `id` query |
| POST | `/api/rooms` | Admin | `room_name` (required), `rate` (required, non-negative), optional `category`, `description`, `status` |
| PUT | `/api/rooms?id=1` | Admin | Any room fields listed above |
| DELETE | `/api/rooms?id=1` | Admin | `id` query; database constraints prevent deleting referenced rooms |

Room status values: `Available`, `Reserved`, `Maintenance`.

### Room availability

`GET /api/availability?room_id=1&check_in=2026-12-20&check_out=2026-12-22`

All three parameters are required. Dates are `YYYY-MM-DD`; checkout must be later than check-in. Existing pending, confirmed, and checked-in reservations block overlapping nights. Checkout/check-in boundaries are treated as non-overlapping.

### Reservations and bookings

| Method | Endpoint | Access | Parameters |
|---|---|---|---|
| GET | `/api/bookings` | Signed-in guest sees own; admin/staff see all | Optional `id` query |
| POST | `/api/bookings` | Signed-in user | `room_id`, `check_in`, `check_out`, optional `guests` |
| PUT | `/api/bookings?id=12` | Admin | `status`: `Pending`, `Confirmed`, `Cancelled`, `Checked-in`, `Checked-out` |
| DELETE | `/api/bookings?id=12` | Admin | Cancels the booking (does not physically delete it) |

The API calculates `total_amount` from the room rate and number of nights. It checks for overlapping dates inside a transaction and responds 409 for a conflict.

### Guests

| Method | Endpoint | Access | Parameters |
|---|---|---|---|
| GET | `/api/guests` or `/api/guests?id=2` | Admin | Optional `id` query |
| PUT | `/api/guests?id=2` | Admin | `username` and/or valid `email` |
| DELETE | `/api/guests?id=2` | Admin | `id` query; referenced guests cannot be removed |

Only `id`, `username`, `email`, `role`, and `created_at` are returned. Passwords are excluded.

### Check-in and check-out

Use `PUT /api/bookings?id=12` with `{"status":"Checked-in"}` or `{"status":"Checked-out"}`. This updates the existing booking status column.

### Payments

| Method | Endpoint | Access | Parameters |
|---|---|---|---|
| GET | `/api/payments` or `/api/payments?id=3` | Admin | Optional `id` query |
| POST | `/api/payments` | Admin | `booking_id`, `amount`, `payment_method`, optional `payment_status` |
| PUT | `/api/payments?id=3` | Admin | Optional `amount`, `payment_method`, `payment_status` |
| DELETE | `/api/payments?id=3` | Admin | `id` query |

Statuses: `Pending`, `Paid`, `Failed`, `Refunded`, `Cancelled`. This schema has no card-number fields; do not send card or bank credentials.

### Resort services

`GET /api/services` and admin-only `POST`, `PUT`, `DELETE` mirror the room endpoints. The supplied database has no services table, so service records use the existing `rooms` table with `category = "Service"`. Existing non-service room records are excluded.

### Staff

| Method | Endpoint | Access | Parameters |
|---|---|---|---|
| GET | `/api/staff` or `/api/staff?id=1` | Admin | Optional `id` query |
| POST | `/api/staff` | Admin | `full_name`, optional `user_id`, `position`, `contact_number` |
| PUT | `/api/staff?id=1` | Admin | Optional `full_name`, `position`, `contact_number` |
| DELETE | `/api/staff?id=1` | Admin | `id` query |

### Reports

`GET /api/reports?from=2026-12-01&to=2026-12-31` (admin only). `from` and `to` are optional `YYYY-MM-DD` dates filtering booking check-in dates. Returns a `summary` object and booking `data`.

### Notifications

| Method | Endpoint | Access | Parameters |
|---|---|---|---|
| GET | `/api/notifications` | Signed-in user sees own; admin/staff see all | None |
| POST | `/api/notifications` | Signed-in user | `message` |
| PUT | `/api/notifications?id=4` | Admin | `status`: `Unread` or `Read` |

The supplied schema has no notification table; these endpoints use the existing `messages` table. A notification POST therefore creates a message owned by the signed-in user.

## Sample requests and responses

Create a booking (session cookie omitted here):

```http
POST /api/bookings
Content-Type: application/json

{"room_id":1,"check_in":"2026-12-20","check_out":"2026-12-22","guests":2}
```

```json
{
  "data": {
    "id": 5,
    "user_id": 2,
    "room_id": 1,
    "check_in": "2026-12-20",
    "check_out": "2026-12-22",
    "guests": 2,
    "total_amount": "3000.00",
    "status": "Pending",
    "created_at": "2026-12-12 14:30:00"
  }
}
```

Check availability:

```http
GET /api/availability?room_id=1&check_in=2026-12-20&check_out=2026-12-22
```

```json
{"room_id":1,"check_in":"2026-12-20","check_out":"2026-12-22","available":false}
```

Add a room (admin session required):

```http
POST /api/rooms
Content-Type: application/json

{"room_name":"Garden Suite","category":"Room","rate":3200,"description":"Garden view","status":"Available"}
```

```json
{"data":{"id":11,"room_name":"Garden Suite","category":"Room","rate":"3200.00","description":"Garden view","status":"Available"}}
```

Record payment (admin session required):

```http
POST /api/payments
Content-Type: application/json

{"booking_id":5,"amount":3000,"payment_method":"Cash","payment_status":"Paid"}
```

```json
{"data":{"id":4,"booking_id":5,"amount":"3000.00","payment_method":"Cash","payment_status":"Paid","payment_date":"2026-12-12 14:30:00"}}
```

Validation error example (422):

```json
{"error":"Valid check_in and later check_out are required."}
```

## Schema notes and limitations

The API uses the `pool_db` connection configured in the existing `php/db_connect.php` and the supplied `database/db.sql` column names. The SQL dump declares `bookings.total_amount`, `bookings.room_id` and `bookings.user_id`; `payments.payment_method` and `payments.payment_status`; and `messages(user_id,message,status)`. Other existing page handlers refer to different columns and/or the `mariden_db` connection. No files outside `api/` were changed. Services and notifications are mapped onto existing tables because no dedicated tables exist. Authentication depends on the application's existing PHP session and therefore must be used from a session-authenticated client.

## Testing

Syntax check: `php -l api/index.php`. To exercise endpoint/database behavior, serve the project through PHP with MySQL `pool_db` loaded from `database/db.sql`, sign in through the existing app, then issue the documented requests with the session cookie. Creating/deleting live bookings and payment records changes database data; use a disposable copy for write-operation checks.

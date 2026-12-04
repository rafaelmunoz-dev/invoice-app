# Invoice App

> 🚧 Work in progress. I'm building this step by step, see the commit history.

An invoice app for freelancers and small businesses: manage clients, create invoices
with several line items, VAT (19 % / 7 % / 0 %) is calculated automatically,
and invoices go from *draft* to *sent* to *paid*.

**Stack:** React (Vite) frontend + my own REST API in plain PHP 8.3 + MySQL.

## Progress

- [x] Database schema and demo data
- [x] API: core and authentication
- [ ] API: clients and invoices
- [ ] Frontend: login and clients
- [ ] Frontend: invoice form, list and print view
- [ ] Dashboard, Docker, Codespaces, CI

## API

A small REST API in plain PHP (no framework). All responses are JSON.

| Method | Endpoint | |
|---|---|---|
| GET | `/api/csrf` | CSRF token for the next requests |
| POST | `/api/register` | create an account (201) |
| POST | `/api/login` | log in |
| POST | `/api/logout` | log out (204) |
| GET | `/api/me` | the logged-in user (401 if nobody is logged in) |
| PUT | `/api/me` | update name and company details |

Errors always look like this, with the matching status code (401, 403, 404, 405, 422):

```json
{ "message": "Please check your input.", "errors": { "email": "Email is required." } }
```

**Login with a session cookie, not a JWT:** the cookie is `HttpOnly`, so JavaScript can't read it
and an XSS bug can't steal the login. The React app and the API will run on the same origin.

**CSRF:** every request that changes data (POST, PUT, PATCH, DELETE) needs the token from `/api/csrf`
in the `X-CSRF-Token` header. The check happens in one place (`public/index.php`), so no endpoint can forget it.

### Run the API locally

You need PHP 8.2+, Composer and MySQL/MariaDB.

```bash
# database (user and password match .env.example)
mysql -u root -p -e "CREATE DATABASE invoice_app CHARACTER SET utf8mb4; CREATE USER 'invoice'@'localhost' IDENTIFIED BY 'invoice'; GRANT ALL ON invoice_app.* TO 'invoice'@'localhost';"
mysql -u invoice -pinvoice invoice_app < database/01_schema.sql
mysql -u invoice -pinvoice invoice_app < database/02_seed.sql

# API on http://localhost:8000
cd api
composer install
composer serve

# tests
composer test
```

Demo login: `demo@example.com` / `password`

## Database

- Money is stored in **cents** (`INT`), never as `FLOAT`, so sums are always exact.
- Invoice numbers (`RE-2026-0001`) are given when an invoice is **sent**, not when the draft is created.
  In Germany invoice numbers must be unique and without gaps, and deleted drafts would leave gaps.
- The table `invoice_counters` keeps the last number per user and year.
- A client that still has invoices can't be deleted (`ON DELETE RESTRICT`).

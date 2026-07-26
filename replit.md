# Chain-IQ + GrandRX Pharmacy

## Overview

A combined PHP/SQLite application serving two distinct frontends from one server:

- **GrandRX Pharmacy** (`/`) — Server-rendered PHP pharmacy storefront (products, cart, checkout, accounts)
- **Chain-IQ Admin Panel** (`/admin`) — React SPA for CRM/wallet management (staff, clients, KYC, crypto deposits, market data)
- **API** (`/api/*`) — PHP JSON backend shared by both frontends

## Stack

- **Backend**: PHP 8.x, SQLite (via PDO), custom front-controller (`api/public/index.php`)
- **Pharmacy frontend**: PHP template pages in `pharmacy/`
- **Admin frontend**: Pre-built React bundle in `static/` + `admin.html`
- **Router**: `router.php` — dispatches all requests for the PHP built-in server

## Running on Replit

```
PHP_CLI_SERVER_WORKERS=10 php -c api/php.ini -S 0.0.0.0:5000 router.php
```

The workflow "Start application" runs this command. The app is available in the preview pane.

## Key URLs

| URL | Description |
|-----|-------------|
| `/` | GrandRX pharmacy storefront |
| `/admin` | Chain-IQ admin panel (React SPA) |
| `/api/health` | API health check + DB status |

## Database

SQLite at `api/storage/app.db`. Schema is managed by numbered migrations in `api/migrations/`. Run migrations with:

```bash
php api/migrate.php
```

## Admin Login

- **Super Admin**: `admin@chain-iq.local` / `Admin123!`
- All staff use password: `ChainIQ!2026`

## Pharmacy Login (sample clients)

- `sophia.harris@example.com` / `lead123`

## Project Structure

```
router.php          — PHP built-in server router
api/                — PHP backend
  public/index.php  — API entry point
  src/              — Controllers, middleware, routes
  migrations/       — SQL schema migrations
  storage/app.db    — SQLite database
pharmacy/           — PHP pharmacy pages
static/             — React build output (JS/CSS)
admin.html          — Admin SPA shell
index.html          — User wallet SPA shell
```

## User Preferences

- Keep existing PHP + SQLite stack; do not migrate to another database

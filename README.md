# Belvoir Realty

A full-stack real estate listing platform built with plain PHP and MySQL — buyers can browse, search, save, and rent/purchase properties; sellers can list, edit, and manage properties, track transactions, and collect reviews.

## Features

- Buyer/seller accounts with role-based dashboards, each with its own KPI stats, toast notifications, and custom confirm dialogs (no bare browser `alert()`/`confirm()`)
- Property search and full CRUD listings (all fields editable post-creation, not just title/price) with image previews before upload
- Save/unsave properties from a single toggle button that stays in sync with the server, no page reload
- A buyer-confirmation workflow for sales/rentals: a seller can assign a buyer by username (linked account) or by name (no account needed), but a linked buyer must actively accept or decline before it counts as a real transaction — declining reverts the listing to active automatically
- Deleting or reverting a sold/rented listing preserves its transaction history instead of silently cascading the data away; only ever-unconfirmed assignments can be cleared
- A "Meet Our Sellers" homepage section ranked by actual completed deals this month (falling back to all-time completed deals so the ranking never looks empty or arbitrary) — no seller gets a "Top Seller" badge without having sold something
- Seller reviews and ratings, profile management with avatar uploads

## Tech stack

- PHP 8.2, mysqli
- MySQL / MariaDB
- Composer (PSR-4 autoloading, [vlucas/phpdotenv](https://github.com/vlucas/phpdotenv))
- PHPUnit
- GitHub Actions CI
- Bootstrap 5 + a custom design system (gold/black palette, shared card/badge/toast/modal components) hand-built on top of it, no UI kit

## Architecture

Each page (`index.php`, `userpage.php`, `buyerpage.php`, ...) is still its own PHP entry point — no framework, no router — but data access is centralized in `src/App/Models/` instead of being duplicated inline on every page:

```
src/App/
  Config.php          # loads .env
  Database.php        # mysqli connection factory
  Auth.php            # session/login guards
  Csrf.php            # CSRF token generation + verification
  Support/Upload.php  # whitelist-based image upload validation
  Models/             # PropertyModel, UserModel, ReviewModel,
                       # TransactionModel, SavedPropertyModel
database/
  schema.sql           # table definitions
  seed.sql              # anonymized sample data for local dev
tests/
  Unit/                # Csrf, Auth, Upload validator
  Integration/Models/   # each Model against a disposable test database
```

## Setup

**Requirements:** PHP 8.1+, MySQL/MariaDB, Composer.

```bash
composer install
cp .env.example .env    # edit DB_HOST / DB_PORT / DB_DATABASE / DB_USERNAME / DB_PASSWORD to match your local MySQL
mysql -u root -p < database/schema.sql
mysql -u root -p real_estate < database/seed.sql
```

Point your web server's document root at the project root (entry-point `.php` files live there — see **Security** below for why `src/`, `tests/`, `database/`, and `.env` stay unreachable). On XAMPP, the simplest option is a directory junction from `htdocs` into wherever this repo lives:

```powershell
New-Item -ItemType Junction -Path "C:\xampp\htdocs\realestatewebsite" -Target "<path to this repo>"
```

Then visit `http://localhost/realestatewebsite/`.

**Demo login** (from `database/seed.sql`): any of `agent_arben` / `agent_elira` / `agent_dritan` (sellers) or `sara_buyer` (buyer), password `Demo1234!`.

## Testing

```bash
mysql -u root -p -e "CREATE DATABASE real_estate_test"
vendor/bin/phpunit
```

Integration tests load `database/schema.sql` into a disposable `real_estate_test` database and truncate it between tests. Connection settings are read from `DB_TEST_HOST` / `DB_TEST_PORT` / `DB_TEST_DATABASE` / `DB_TEST_USERNAME` / `DB_TEST_PASSWORD` env vars (defaults match a typical XAMPP setup); CI overrides these to match its MySQL service container. See `.github/workflows/ci.yml`.

## Security

A few things worth calling out from hardening this project:

- **Fixed a critical unauthenticated file upload vulnerability.** `update_property.php` previously had no authentication check at all, and it plus `add_property.php`/`editprofile.php` accepted image uploads with no extension or MIME-type validation, writing the attacker-controlled filename directly into a web-served directory — a realistic path to remote code execution. Fixed with a whitelist-based validator (`src/App/Support/Upload.php`) that inspects real file content via `finfo`, not the client-supplied filename/MIME header, plus a `.htaccess` in `uploads/` disabling PHP execution as defense in depth.
- **Closed IDOR (insecure direct object reference) bugs** in `update_property.php`, `update_status.php`, and `edit_property_form.php`, where any logged-in user could modify or reassign a property they didn't own by guessing/incrementing its ID.
- **Added CSRF protection** to every state-changing form and AJAX call.
- Database credentials live in `.env` (gitignored), not in source.
- `src/`, `tests/`, `database/`, `vendor/`, and `.env` are blocked from direct web access via `.htaccess`, even though entry-point scripts share the same directory (no separate `public/` webroot).

## Deployment (Railway)

The app is deployed with zero code restructuring — same flat entry-point layout, same `.htaccess`-based protection of `src/`, `tests/`, `database/`, `vendor/`, and `.env` as local dev.

1. **Push to GitHub** (Railway deploys from a connected repo).
2. **New Railway project → Add a MySQL database** (from Railway's database templates).
3. **New service → Deploy from GitHub repo** (this repo). It deploys from the committed `Dockerfile` (`php:8.2-apache`) rather than Railway's Nixpacks auto-detection - Nixpacks' PHP provider serves via nginx + php-fpm, which ignores `.htaccess` entirely, so it wouldn't enforce the internals-blocking rules below. The Dockerfile enables `mod_rewrite` and `AllowOverride All` so `.htaccess` actually applies, same as local Apache/XAMPP.
4. **Set environment variables** on the PHP service (Settings → Variables) - reference the MySQL service's own variables rather than hardcoding them:
   - `DB_HOST` → the MySQL service's host variable
   - `DB_PORT` → its port variable
   - `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` → matching MySQL service variables
   - `APP_ENV=production`, `APP_DEBUG=false`
   
   No `.env` file is deployed (it's gitignored); `Config::get()` falls back to real environment variables, which is exactly what Railway provides.
5. **Load the schema once**, pointed at Railway's MySQL instead of local: `mysql -h <host> -P <port> -u <user> -p<password> <database> < database/schema.sql`, then `seed.sql` for demo data.
6. **Generate a public domain** (Settings → Networking → Generate Domain).
7. **Verify the `.htaccess` protections actually took effect** before calling it done - e.g. `curl -I https://<your-domain>/.env` and `curl -I https://<your-domain>/database/schema.sql` should both come back `403`/`404`, not `200`.

**Known limitation:** `uploads/properties` and `uploads/profile_pics` write to local disk, which most PaaS free tiers wipe on redeploy. Fine for a portfolio demo; a persistent Railway Volume mounted at `uploads/` (or moving to S3-compatible object storage) would fix it for real production use.

## Roadmap / known limitations

- No client-side or server-side pagination on listings yet.
- Entry points are still one-file-per-page rather than a front controller with clean URLs/routing — a reasonable next step if this grows further.
- No automated browser/UI tests (PHPUnit covers the PHP logic layer only).

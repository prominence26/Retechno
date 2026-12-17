# Install Retecho locally

Install PHP 8.2 or later with BCMath, PDO PostgreSQL, GD with WebP, OpenSSL, cURL, Fileinfo, Mbstring, XML, and ZIP. Install Composer 2, PostgreSQL 15 or later, and a current Node.js LTS release.

Create the database and a user. Run this interactively from a PostgreSQL administrator session.

```sql
CREATE ROLE retecho LOGIN;
\password retecho
CREATE DATABASE retecho OWNER retecho;
CREATE DATABASE retecho_test OWNER retecho;
```

Copy `.env.example` to `.env` and enter the database credentials. The Laravel 11 requirement currently triggers security advisories. The lockfile can be installed for isolated local development, subject to your Composer version’s advisory policy. Keep the normal audit policy enabled. See [Deployment](DEPLOYMENT.md).

```sh
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed
npm ci
npm run build
php artisan serve
```

Open [http://127.0.0.1:8000](http://127.0.0.1:8000). For frontend hot reload, run `npm run dev` in a second terminal. Run `php artisan schedule:work` to process expired reservations while developing.

## Demo data

Set `APP_ENV=local`, `RETECHO_DEMO_CATALOG=true` and `RETECHO_SIMULATOR=true` in your local environment.

```sh
php artisan db:seed --class=DemoSeeder
```

The seeded accounts are listed in [README](README.md). The seeder generates the records through the same validation, ledger, checkout, and order services used by Retecho. Example references are fictional. Each demo card and detail page labels them. Completed simulator orders are available in order history.

For phone verification testing, set `RETECHO_OTP_TEST_INBOX=true`. The requested code will be available in the requesting session. Use `MAIL_MAILER=log` locally and find verification and password reset messages in the Laravel logs. Production uses a configured mail transport.

## Administrator access

Register and verify an ordinary, active account. On the server, run `php artisan retecho:make-admin admin@example.test` with the verified account’s email, then confirm the promotion. Sign in and open `/admin`. Demo accounts cannot be promoted. Normal signup accepts buyer or seller. Keep separate test credentials for admin verification.

The preconfigured Windows workspace includes portable PHP and PostgreSQL. To start both services from an existing terminal, run `node scripts/start-preview.mjs`, then open [the local preview](http://127.0.0.1:8000/). The local preview checks for expired reservations as you browse.

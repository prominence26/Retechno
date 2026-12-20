# Retechno

A web marketplace for second-hand electronics and spare parts.

Live site: https://retecho-prominence26.vercel.app/ (the address keeps the old spelling)

## The problem

People keep usable phones, laptops and parts in drawers, or throw them away, because selling them is difficult. Buyers do not trust second-hand listings either: the specs are often wrong, and a wrong part does not fit. Working devices become e-waste while other people buy new ones.

Retechno checks the specs of every listing against a reference profile of that device model, and shows how much e-waste and CO₂e each reused device avoids.

## Target users

- **Buyers** who want an affordable device or the right spare part
- **Sellers** who have devices or parts they no longer use, including small repair shops
- **Admins** who keep the listings and reference data reliable

## Features

- Register, log in, log out and reset a password
- Become a seller with one button
- Create, edit and delete listings with up to 5 photos
- **Validation Engine**: rejects RAM, storage or architecture that the device model never had
- **Green Impact Calculator**: estimates e-waste diverted and CO₂e avoided
- Search and filter by category, condition and price
- Save listings and compare up to 4 side by side
- Messages between buyer and seller
- Cart, checkout with a **simulated payment**, order tracking and seller reviews
- Admin pages for users, listings, categories, reference profiles and reports

## Tech stack

- Laravel 11 (PHP 8.2 or newer), Eloquent and Blade
- Bootstrap 5.2 and Sass, built with Vite
- Login pages from `laravel/ui`
- MySQL or MariaDB locally, PostgreSQL (Neon) on the live site, hosted on Vercel

## Run it on your computer

You need PHP 8.2 or newer, Composer, Node.js 20 or newer, and MySQL or MariaDB (XAMPP works).

1. Get the code and install the packages.

   ```
   git clone https://github.com/prominence26/Retechno.git
   cd Retechno
   composer install
   npm install
   ```

2. Create an empty database named `retechno`.

3. Copy `.env.example` to `.env`. Set `DB_USERNAME` and `DB_PASSWORD` for your own database, then create the app key.

   ```
   php artisan key:generate
   ```

4. Create the tables with demo data, link the photo folder, and build the CSS.

   ```
   php artisan migrate:fresh --seed
   php artisan storage:link
   npm run build
   ```

   `migrate:fresh` erases everything in that database first.

5. Start the app and open http://127.0.0.1:8000.

   ```
   php artisan serve
   ```

Password reset emails are not sent. They are written to `storage/logs/laravel.log`.

Run the tests with `php artisan test`. They use a temporary SQLite database, so your demo data is safe.

## Test accounts

| Role | Email | Password |
|---|---|---|
| Admin | admin@retechno.test | retechno123 |
| Seller | seller@retechno.test | retechno123 |
| Second seller | seller2@retechno.test | retechno123 |
| Buyer | buyer@retechno.test | retechno123 |

## Contributions

| Name | Parts of the project |
|---|---|
| Alden Viriya Tanudjaja | |
| Hilal Ihsan Ramadhan | |
| Jonathan Gho | |
| Kenji Malvin | |

## More documents

- [docs/DEPLOY.md](docs/DEPLOY.md): how to put the app on Vercel and Neon
- [docs/QA_PREP.md](docs/QA_PREP.md): where each requirement is in the code

The demo photos and the home page picture are AI-generated.

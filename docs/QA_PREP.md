# Q&A preparation

For each requirement: where it is in the code, and a short answer you can say in your own words. Line numbers match the code at the time of writing.

## How one request works

Practise this path first. It answers most questions.

1. The browser sends `POST /listings`. The route is at [web.php:38](../routes/web.php#L38).
2. The route group runs the `auth` and `seller` middleware: [web.php:35](../routes/web.php#L35).
3. `ListingRequest` validates the form and runs the Validation Engine: [ListingRequest.php:22](../app/Http/Requests/ListingRequest.php#L22).
4. `ListingController@store` saves the listing and photos: [ListingController.php:89](../app/Http/Controllers/ListingController.php#L89).
5. The controller redirects to `listings.show` with a success message. The view is `resources/views/listings/show.blade.php`.

## Required items

### Register, login and logout
- [web.php:26](../routes/web.php#L26)
- [RegisterController.php:48](../app/Http/Controllers/Auth/RegisterController.php#L48)
- [login.blade.php:12](../resources/views/auth/login.blade.php#L12)

We generated login with `php artisan ui bootstrap --auth`. `Auth::routes()` adds all the login, register, logout and password reset routes. We only added the username field. Passwords are stored as hashes, never as plain text.

### User actions
- [web.php:51](../routes/web.php#L51)

After login, a user can sell, save, compare, message, buy, review and report. A buyer becomes a seller with one button: [SellerController.php:10](../app/Http/Controllers/SellerController.php#L10).

### Protected pages
- [app.php:18](../bootstrap/app.php#L18)
- [CekAdmin.php:12](../app/Http/Middleware/CekAdmin.php#L12)
- [web.php:87](../routes/web.php#L87)

`auth` sends guests to the login page. `admin` is our own middleware: if the role is not admin, it redirects home with a message. `auth` comes first, because `CekAdmin` needs a logged-in user to read the role.

### Another user's data
- [DeviceListingPolicy.php:11](../app/Policies/DeviceListingPolicy.php#L11)
- [ListingController.php:100](../app/Http/Controllers/ListingController.php#L100)

Middleware checks the role, but a policy checks ownership. If a seller opens the edit page of another seller's listing, the policy says no and Laravel shows our 403 page.

### CRUD on the main data
- Create: [ListingController.php:89](../app/Http/Controllers/ListingController.php#L89)
- Read: [ListingController.php:18](../app/Http/Controllers/ListingController.php#L18) and [ListingController.php:56](../app/Http/Controllers/ListingController.php#L56)
- Update: [ListingController.php:105](../app/Http/Controllers/ListingController.php#L105)
- Delete: [ListingController.php:118](../app/Http/Controllers/ListingController.php#L118)

Listings are the main data. Delete is a soft delete: it fills `deleted_at`, so messages and reports about the listing still work. A sold listing cannot be edited or deleted.

### MVC
- [web.php:32](../routes/web.php#L32)
- [ImpactController.php:10](../app/Http/Controllers/ImpactController.php#L10)
- `resources/views/impacts/index.blade.php`

The route only names a controller method. The controller gets data from the models and passes it to a view by name. The view only shows it.

### Migrations and Eloquent relationships
- [2026_01_01_000005_create_device_listings_table.php:11](../database/migrations/2026_01_01_000005_create_device_listings_table.php#L11)
- [DeviceListing.php:46](../app/Models/DeviceListing.php#L46)
- [User.php:48](../app/Models/User.php#L48)

Each table has its own migration, and parent tables come first. One-to-many: a user has many listings. One-to-one: a device model has one reference profile. Many-to-many: saved listings, with a pivot table. There is no raw SQL.

### Validation and @csrf
- [ListingRequest.php:22](../app/Http/Requests/ListingRequest.php#L22)
- [create.blade.php:10](../resources/views/listings/create.blade.php#L10)
- [form-fields.blade.php:20](../resources/views/listings/form-fields.blade.php#L20)

If a rule fails, Laravel goes back to the form. `old()` refills the fields and `@error` shows the message under the right one. `@csrf` adds a secret token, so another website cannot send our form for the user. Browsers clear file fields after an error, so photos must be chosen again.

### Session and flash messages
- [ListingController.php:115](../app/Http/Controllers/ListingController.php#L115)
- [app.blade.php:13](../resources/views/layouts/app.blade.php#L13)

`->with('pesan', ...)` keeps a message in the session for one request. The layout shows it, so every page gets messages without extra code. `pesan` is success (green) and `status` is a warning (yellow).

### One layout and a menu that changes
- [app.blade.php:21](../resources/views/layouts/app.blade.php#L21)
- [navbar.blade.php:16](../resources/views/components/navbar.blade.php#L16)

Every page uses `@extends('layouts.app')` and fills `@section('content')`. The navbar uses `@auth`, `@guest` and the role to choose the links.

## Bonus items

- **Seeders:** [DatabaseSeeder.php:10](../database/seeders/DatabaseSeeder.php#L10). One command gives accounts, listings, orders and messages. Names come from Faker in a loop.
- **File upload:** [ListingController.php:135](../app/Http/Controllers/ListingController.php#L135). Photos go to `storage/app/public/listings`. The database keeps only the path.
- **Search and filter:** [ListingController.php:18](../app/Http/Controllers/ListingController.php#L18). The form uses GET, so the filters stay in the URL and the result can be shared. Each filter adds one `where` to the query.

## Our two special features

### Validation Engine
- [HardwareValidationService.php:13](../app/Services/HardwareValidationService.php#L13)
- Called from [ListingRequest.php:46](../app/Http/Requests/ListingRequest.php#L46)

Each device model has a reference profile with the RAM sizes, storage sizes and architecture that really exist. `check()` compares the form with it and returns one message for each wrong field. It runs on create and on update. It cannot prove that the device is real: it only rejects specs that are impossible for that model.

### Green Impact Calculator
- [GreenImpactCalculator.php:10](../app/Services/GreenImpactCalculator.php#L10)
- [GreenImpactCalculator.php:22](../app/Services/GreenImpactCalculator.php#L22)

E-waste diverted = mass × 0.95. CO₂e avoided = footprint of making the device × 0.65 × battery health. Both factors are our own assumptions, so the result is an estimate. Dashboards count only completed orders.

Example: a phone with a footprint of 61 kg and 90% battery avoids 61 × 0.65 × 0.90 = 35.69 kg CO₂e.

## Questions the lecturer may ask

**What happens to uploaded photos in production?**
They are saved on the server's own disk. Vercel can replace that server after a restart or a new deploy, and then uploaded photos are lost. The demo photos always show because they are built into the image. We accept this limit for a course project. A real product would use cloud storage such as S3, which Laravel supports as another disk.

**What if two buyers check out the same device at the same time?**
[OrderController.php:56](../app/Http/Controllers/OrderController.php#L56). Checkout runs in a transaction and locks the listing rows. The second buyer waits, then sees that the device is sold. If any step fails, nothing is saved.

**Why can one checkout create two orders?**
[OrderController.php:63](../app/Http/Controllers/OrderController.php#L63). Each seller ships their own items, so each seller needs an order with its own status.

**Is the payment real?**
No. It is one button that marks the order as paid. The page says so.

**Can someone register as admin by changing the form?**
No. `role` is not in `$fillable`, so Laravel ignores it: [User.php:15](../app/Models/User.php#L15). A test proves it: [MarketplaceTest.php:44](../tests/Feature/MarketplaceTest.php#L44).

**Why `with([...])` in the list pages?**
[ListingController.php:28](../app/Http/Controllers/ListingController.php#L28). It loads the photos and sellers of all listings in a few queries. Without it, each card would run its own queries. This is the N+1 problem.

**Why is `/listings/create` above `/listings/{listing}`?**
Laravel uses the first route that matches. Our ids must also be numbers: [web.php:22](../routes/web.php#L22).

**Why a service class and not code in the controller?**
The same calculation is used on listing cards, the dashboard, the compare page and the impact page. One class means one place to change it.

**How do you test the app?**
`php artisan test` runs 15 feature tests on a temporary database. They cover login, roles, ownership, CRUD, the Validation Engine, the impact formula and checkout.

# Retechno: revision plan and result

The first version was built far beyond the course: React and Inertia instead of Blade and Bootstrap, hand-written login, a wallet, a payment gateway, phone codes, 39 tables and 13 service classes. This revision rebuilds it the way the course teaches, small enough for the whole team to explain. In the tables below, "Now" is the old version and "After" is the current one.

## Rubric minimum requirements: proof

| Done | Requirement | File | Checked by |
|---|---|---|---|
| ✅ | Register, login, logout | [web.php:26](../routes/web.php#L26), `app/Http/Controllers/Auth/`, `resources/views/auth/` | `test_a_visitor_can_register_log_out_and_log_in` |
| ✅ | User actions | [web.php:51](../routes/web.php#L51) | `test_an_order_goes_from_checkout_to_review` |
| ✅ | Protected pages | [app.php:18](../bootstrap/app.php#L18), [web.php:35](../routes/web.php#L35), [web.php:87](../routes/web.php#L87) | `test_guests_are_sent_to_login`, `test_buyers_cannot_open_seller_or_admin_pages` |
| ✅ | CRUD on the main data | [ListingController.php:18](../app/Http/Controllers/ListingController.php#L18), [ListingController.php:89](../app/Http/Controllers/ListingController.php#L89), [ListingController.php:105](../app/Http/Controllers/ListingController.php#L105), [ListingController.php:118](../app/Http/Controllers/ListingController.php#L118) | `test_a_seller_can_create_edit_and_delete_a_listing` |
| ✅ | MVC | `routes/web.php`, `app/Http/Controllers/`, `resources/views/` | `test_every_page_opens_with_the_demo_data` |
| ✅ | Migrations + Eloquent | `database/migrations/`, [DeviceListing.php:46](../app/Models/DeviceListing.php#L46), [User.php:48](../app/Models/User.php#L48) | `migrate:fresh --seed` on MariaDB |
| ✅ | Validation + `@csrf` | [ListingRequest.php:22](../app/Http/Requests/ListingRequest.php#L22), [form-fields.blade.php:20](../resources/views/listings/form-fields.blade.php#L20), [create.blade.php:10](../resources/views/listings/create.blade.php#L10) | `test_invalid_input_returns_errors` |
| ✅ | Flash messages | [ListingController.php:115](../app/Http/Controllers/ListingController.php#L115), [app.blade.php:13](../resources/views/layouts/app.blade.php#L13) | Seen on every form in the manual walk |
| ✅ | Bonus: seeders, upload, search and filter | [DatabaseSeeder.php:10](../database/seeders/DatabaseSeeder.php#L10), [ListingController.php:135](../app/Http/Controllers/ListingController.php#L135), [ListingController.php:18](../app/Http/Controllers/ListingController.php#L18) | Manual walk |

Not finished: the contribution table in the README (the team fills it in) and the new deployment to the live site ([DEPLOY.md](DEPLOY.md)).

Not tested: PostgreSQL and the Docker image. `DEPLOY.md` has a rehearsal step for both the tables and the queries.

## SOP conventions

| Convention | Now | After |
|---|---|---|
| Blade + Bootstrap 5.2 through Vite | React + Tailwind | `resources/sass/app.scss`, `resources/js/app.js` |
| `layouts.app` + `components/navbar` | `common.tsx` | Both, with `@auth` / `@guest` and role menus |
| Named, plural routes; `/create` above `/{id}` | 5 names, mixed URLs | Route list below |
| Route model binding | Often `int $listing` | Everywhere; missing id gives 404 |
| `CekAdmin` aliased `admin`, redirect + message | Generic `RequireRole`, 403 | `CekAdmin`, `CekSeller` in `bootstrap/app.php` |
| `role` not in `$fillable` | Correct, but models use `$guarded = []` | `$fillable` on every model, `role` left out |
| Default migrations kept (users, cache, jobs) | Merged into a custom file, no jobs | Laravel's three default files |
| Unique rule ignores own row | Correct | Kept |
| Seeders: Faker in a loop, all in `DatabaseSeeder` | Demo data in a separate flag-guarded seeder | One seeder per area, all registered |
| Totals by collection methods in the controller | SQL window functions and `selectRaw` | `count`, `sum`, `groupBy`, `countBy` |
| Filter in the query | Raw `lower() like` | `whereLike()`, case-insensitive on MySQL and PostgreSQL |
| Login never hand-written | Hand-written | Generated |
| Custom 404 page | None | `errors/404`, `errors/403` using the layout |

## Keep, simplify, cut

### Models: 23 → 12
| Model | Decision |
|---|---|
| `User` | Simplify: drop phone, demo, verification, wallet relations |
| `DeviceCategory` | Simplify: `name` only; filter by id, so no slug or enabled flag |
| `DeviceModel` | Keep; brand becomes a text column |
| `DeviceReferenceProfile` | Simplify: one per model; drop serial pattern, configurations, source, demo |
| `DeviceListing` | Simplify: statuses `active`, `sold`, `hidden`; keep soft deletes |
| `ListingImage` | Keep (up to 5 photos) |
| `Conversation`, `Message` | Simplify: no thread status, unread counts or polling |
| `Order`, `OrderItem` | Simplify: see "One order per seller" below |
| `SellerReview` | Simplify: one per order |
| `ListingReport` | Keep: feeds the admin reports page |
| `DeviceBrand` | Cut: one text column does the job |
| `HardwareReferenceSource` | Cut: source importing is out of scope |
| `Cart` | Cut: the cart becomes a user–listing pivot, like saved and compare |
| `Payment`, `Shipment` | Cut: payment is one simulated button; courier and tracking move to `orders` |
| `EnvironmentalLedger` | Cut: impact is calculated from the profile when shown |
| `ListingStatusHistory`, `AuditLog`, `SupportRequest`, `WalletAccount`, `WalletTransaction` | Cut: out of scope |
| `UserProfile` | Cut: account settings need only `users` columns; bio, avatar and leaderboard go |

### Migrations
All 6 are replaced by one file per table, parents first. Cut with them: `social_identities`, `otp_challenges`, `recent_searches`, `addresses`, `payment_methods`, `payment_webhook_events`, `notifications`, `private_images`.

### Services: 13 → 2
| Service | Decision |
|---|---|
| `HardwareValidationService` | Keep, the **Validation Engine**: one method comparing RAM, storage and architecture with the profile, returning errors keyed by field |
| `GreenImpactCalculator` | Keep: constants `0.95` and `0.65`, methods `wasteKg()` and `co2Kg()`; plain decimals instead of BCMath |
| `Catalog` | Cut: search moves to `ListingController@index`; the visibility scope stays on the model |
| `ListingService`, `OrderService`, `ImpactService` | Cut: short enough for controllers once audit, locking layers and demo flags are gone |
| `PaymentService`, `WalletService`, `Gateway/*` | Cut: no gateway, no wallet |
| `PhoneVerification`, `ReferenceManager`, `SerialRule`, `DeploymentPreview` | Cut: the features they serve are cut |
| `SafeImage` | Cut: replaced by `store('listings', 'public')` |

### Controllers
| Now | Becomes |
|---|---|
| `AuthController` | Generated `Auth/*`; delete the unused `VerificationController` and its view |
| `CatalogController` | `HomeController`, `ListingController` (index, show), `SellerController@show`, `SavedListingController`, `ComparisonController`, `ReportController` |
| `SellerController` | `ListingController` (mine, create, store, edit, update, destroy), `SellerController@store` |
| `TradeController` | `CartItemController`, `OrderController`, `ReviewController` |
| `MessagesController` | `ConversationController`, `MessageController` |
| `AccountController` | `ProfileController`, `ImpactController` |
| `AdminController` | `Admin/` `DashboardController`, `UserController`, `ListingController`, `CategoryController`, `ReferenceProfileController`, `ReportController` |

### Everything else
- **Middleware:** cut `HandleInertiaRequests`, `RequirePhone`, `RequireRole`. Add `CekAdmin`, `CekSeller`, and `CekSuspended` on all web pages, which logs a suspended user out with a message.
- **Policies:** keep all three. Cut the manual `Gate::policy` lines, since Laravel finds them by name.
- **`ListingRequest`:** keep for both store and update, and it calls the Validation Engine.
- **Cut:** `ListingResource`, `MarketplaceActivity`, `routes/api.php`, `routes/console.php`, `config/retecho.php`, `config/services.php`, all React, TypeScript, Tailwind, Vitest and Playwright files, `inertia-laravel`, `socialite`, `ext-bcmath`, `circuit-auth.jpg`.
- **`AppServiceProvider`:** only `Paginator::useBootstrapFive()` remains. Neon settings move to environment variables.
- **`bootstrap/app.php`:** keep the Vercel-only trusted proxy lines, or the live site generates `http` links.

### Behaviour users will notice
- Guests must log in to compare (today it works from the session).
- Login is by email only; username is display only.
- Everyone registers as a buyer, then clicks "Become a seller".
- Gone: sort options, recent searches, search suggestions, recommendations, archive/cancel listing, impact by month.

## Final tables

Laravel's own: `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

| Table | Main columns | Relationships |
|---|---|---|
| `users` | name, username, email, password, + `role`, `suspended_at` in their own migration, as in SOP Session 12 | has many listings, orders, reviews |
| `device_categories` | name (unique) | has many device models |
| `device_models` | device_category_id, brand, name | belongs to category, has one profile, has many listings |
| `device_reference_profiles` | device_model_id (unique), ram_options, storage_options (JSON), architecture, mass_kg, carbon_kg | belongs to device model (one-to-one) |
| `device_listings` | seller_id, device_model_id, title, description, condition, price, ram, storage, architecture, battery_health, status, deleted_at | belongs to seller and model, has many images |
| `listing_images` | device_listing_id, path | belongs to listing |
| `saved_listings`, `product_comparisons`, `cart_items` | user_id, device_listing_id | three many-to-many pivots with the same shape |
| `orders` | buyer_id, seller_id, status, total, address (encrypted, as today), courier, tracking_number, completed_at | belongs to buyer and seller, has many items, has one review |
| `order_items` | order_id, device_listing_id, price | belongs to order and listing |
| `seller_reviews` | order_id (unique), seller_id, buyer_id, rating, body | belongs to order |
| `conversations` | device_listing_id, buyer_id, seller_id | has many messages |
| `messages` | conversation_id, sender_id, body | belongs to conversation |
| `listing_reports` | device_listing_id, reporter_id, reason, details, status | belongs to listing |

**One order per seller.** Checkout groups the cart with `groupBy('seller_id')` and creates one order for each seller. Status then lives in one place, the order: `paid`, `shipped`, `completed`. Checkout keeps one database transaction with a row lock, so two buyers cannot buy the same device.

## Final routes

`Auth::routes()` adds `login`, `register`, `logout` and `password.*`.

**Public**
| Name | Method and URL |
|---|---|
| `welcome` | GET `/` |
| `listings.index` | GET `/listings` |
| `listings.show` | GET `/listings/{listing}` (below `/create` and `/mine`) |
| `sellers.show` | GET `/sellers/{seller}` |
| `impacts.index` | GET `/impacts` |

**`auth`**
| Name | Method and URL |
|---|---|
| `home` (dashboard) | GET `/home` |
| `profiles.edit`, `.update`, `.password` | GET `/profiles/edit`, PUT `/profiles`, PUT `/profiles/password` |
| `sellers.store` (become a seller) | POST `/sellers` |
| `saved-listings.index`, `.store`, `.destroy` | GET `/saved-listings`, POST and DELETE `/saved-listings/{listing}` |
| `comparisons.index`, `.store`, `.destroy` | same shape, `/comparisons` (max 4) |
| `cart-items.index`, `.store`, `.destroy` | same shape, `/cart-items` |
| `reports.store` | POST `/listings/{listing}/reports` |
| `conversations.store`, `.index`, `.show` | POST `/listings/{listing}/conversations`, GET `/conversations`, GET `/conversations/{conversation}` |
| `messages.store` | POST `/conversations/{conversation}/messages` |
| `orders.index`, `.create`, `.store`, `.show` | GET `/orders`, GET `/orders/create`, POST `/orders`, GET `/orders/{order}` |
| `orders.complete` | PUT `/orders/{order}/complete` |
| `reviews.store` | POST `/orders/{order}/reviews` |

**`['auth', 'seller']`**
| Name | Method and URL |
|---|---|
| `listings.mine`, `.create`, `.store` | GET `/listings/mine`, GET `/listings/create`, POST `/listings` |
| `listings.edit`, `.update`, `.destroy` | GET `/listings/{listing}/edit`, PUT and DELETE `/listings/{listing}` |
| `orders.sales`, `.ship` | GET `/orders/sales`, PUT `/orders/{order}/ship` |

**`['auth', 'admin']`, prefix `/admin`, names `admin.*`**
| Name | Method and URL |
|---|---|
| `admin.dashboard` | GET `/admin` |
| `admin.users.index`, `.update` | GET `/admin/users`, PUT `/admin/users/{user}` (suspend or restore) |
| `admin.listings.index`, `.update`, `.destroy` | GET `/admin/listings`, PUT and DELETE `/admin/listings/{listing}` |
| `admin.categories.*` | index, create, store, edit, update, destroy |
| `admin.reference-profiles.*` | index, create, store, edit, update, destroy; one form saves the device model and its profile |
| `admin.reports.index`, `.update` | GET `/admin/reports`, PUT `/admin/reports/{report}` |

A category or profile still in use cannot be deleted; the admin gets a message instead of a database error.

## Slide statements to update

This list comes from the code. Compare it with the slides.
- **Models table:** now 12 models; brands, ledger, payment, wallet, audit and support are gone.
- **Testing:** "Playwright" and "Vitest" become PHPUnit feature tests.
- **Payment:** any wallet, gateway or reservation wording becomes "simulated payment, one button".
- **Login:** remove Google, Facebook, phone OTP and email verification.
- **Validation Engine:** checks RAM, storage and architecture; no serial numbers.
- **Green Impact:** calculated live, not stored in a ledger; no leaderboard.
- **Database:** MySQL locally, PostgreSQL (Neon) on the live site.
- "Blade builds the pages, Bootstrap handles the styling" becomes true.

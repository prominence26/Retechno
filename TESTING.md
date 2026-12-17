# Testing

Use a separate PostgreSQL database owned by the test user. The backend suite uses Laravel’s refresh-database trait. Never point it at a shared development or production database.

```sh
DB_DATABASE=retecho_test php artisan test
npm test
npm run build
```

PowerShell equivalent for the database selection:

```powershell
$env:DB_DATABASE='retecho_test'
php artisan test
Remove-Item Env:DB_DATABASE
```

The PHPUnit suite checks authentication, moderation access, catalog filtering, listing acceptance and rejection, encrypted serials, formula results, messaging authorization, wallet isolation, simulated checkout, seller shipment and receipt, official status verification, signed callback replay, and impact accounting. The callback test uses an intercepted HTTP fixture. No payment provider account or live credentials are needed.

## Browser tests

Seed the development demo catalog and build the frontend before running Playwright. Use the preview as a disposable local test shop. The checkout test creates a simulated failed order and returns the listing to the catalog.

```sh
npx playwright install chromium
npm run test:e2e
```

Set `RETECHO_TEST_URL` to test a different local server. Set `RETECHO_BROWSER_CHANNEL=msedge` or `chrome` to use an installed browser. Browser tests cover catalog search, product detail, guest comparison, simulated checkout, and responsive navigation.

## Implementation and verification by phase

| Phase | Files and outcome | Verification |
|---|---|---|
| 1. Workspace setup | The previously empty repository now contains the Laravel bootstrap, Composer lockfile, and Vite configuration. | Composer validated the lockfile. PostgreSQL migrations and the frontend build ran locally. |
| 2. Database and authentication | The identity migrations, authentication controller, phone verification service, and policies implement signup, sessions, recovery, and role gates. | PHPUnit exercises verification, username login, password recovery, OTP limits, and authorization. |
| 3. UI foundation | The shared React shell, shadcn/ui primitives, and stylesheet provide desktop navigation and a mobile bottom bar. | Playwright checks desktop navigation and 320- and 390-pixel layouts. |
| 4. Marketplace | The catalog service, REST endpoints, and Inertia pages serve search, filters, detail, favorites, and comparison. | PHPUnit and Playwright exercise those routes and listing visibility. |
| 5. Core project technology | The hardware, listing, reference, and impact services implement pre-persistence validation, reference versioning, CSV preview, and atomic calculation. | PHPUnit checks rejected records, exact decimals, encrypted serials, and CSV preview and commit. |
| 6. Seller and buyer tools | Seller, messaging, account, and review routes manage inventory, notifications, and reviews. | PHPUnit checks participant restrictions, read state, notifications, verified-purchase eligibility, and shipment confirmation. |
| 7. Checkout and wallet | Order, payment, and wallet services reserve unique stock and handle simulated payment and provider callbacks. | PHPUnit checks expiry, failed and cancelled outcomes, signed callback replay, and a completed sale. Playwright verifies stock release in the local checkout UI. |
| 8. Administration | The administrator dashboard exposes users, listings, references, categories, reports, transactions, ledger, support, and audit records. | PHPUnit checks the admin role gate, reference import, moderation, and public visibility. |
| 9. Testing | The workspace includes PostgreSQL feature tests, Vitest, and Playwright. | See the commands above. |
| 10. Local release | The production frontend build runs with the seeded Laravel preview. | Live provider verification requires credentials and provider decisions. The Laravel 11 dependency advisory blocks public deployment. |

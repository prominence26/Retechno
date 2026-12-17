# Deployment

## Protected Vercel review preview

`Dockerfile.vercel` builds the locked Laravel 11 application with PHP 8.4, FrankenPHP, and the compiled Vite frontend. Vercel Authentication protects the Preview environment. The dedicated Neon database stores synthetic catalog data, sessions, and uploaded images. The preview checks expired reservations on marketplace traffic. The production scheduler remains the mechanism for scheduled maintenance on a continuously running installation. [Vercel’s Laravel hosting guide](https://vercel.com/kb/guide/laravel-php-with-docker)

Create a distinct application key as a Vercel Preview secret. Set `APP_ENV=preview`, `RETECHO_HOSTED_PREVIEW=true`, `RETECHO_DEMO_CATALOG=true`, `RETECHO_SIMULATOR=true`, `RETECHO_DATABASE_IMAGES=true`, and `MAIL_MAILER=array` for Preview. Connect a dedicated PostgreSQL resource to this environment. Laravel accepts the managed `DATABASE_URL` here. Use its direct connection for the initial `php artisan migrate --force` and `php artisan db:seed --class=DemoSeeder --force` commands. Check the target before running migrations or seeds. Run `vercel deploy --environment preview` for the review URL.

To deliver account verification emails from Preview, configure a transactional SMTP provider and verify the sender in that provider. In Vercel Preview, set `MAIL_URL` as a sensitive variable containing the provider's SMTP URL, set `MAIL_FROM_ADDRESS` to the verified sender, and replace `MAIL_MAILER=array` with `MAIL_MAILER=smtp`. Redeploy and register with a test inbox you control. Follow the received link and confirm the account can open a protected page. [Vercel email delivery guide](https://vercel.com/kb/guide/sending-emails-from-an-application-on-vercel)

## Production status

Production launch is blocked with the required Laravel 11 version. Laravel 11 reached the end of security support on March 12, 2026, and the resolved Laravel 11 package has published advisories. Keep routine Composer audit enforcement enabled. A maintained compatible branch and a clean current security review are prerequisites for public deployment. [Laravel 11 support policy](https://laravel.com/docs/11.x/releases)

The local preview binds to loopback. Demo records, test OTP delivery, and simulated payments only function in local and test environments with their respective flags enabled.

## Deployment configuration after the dependency blocker is resolved

Serve the Laravel `public` directory on HTTPS. Set `APP_ENV=production`, `APP_DEBUG=false`, and `SESSION_SECURE_COOKIE=true`. Use PostgreSQL with appropriately scoped credentials, private storage for uploaded photos, and encrypted backups. Keep `APP_KEY` outside source control and retain recovery backups. Configure mail before allowing registration. Leave OTP enforcement off until the SMS service is configured and verified. Keep the payment and social integrations unconfigured until their provider decisions, credentials, and callback URLs are ready.

```sh
composer install --no-dev --prefer-dist --optimize-autoloader
composer audit --no-dev
npm ci
npm run build
php artisan migrate --force
php artisan db:seed --force
php artisan optimize
```

Set a scheduler entry to call `php artisan schedule:run` each minute and monitor the failed-reservation, moderation, and payment audit records. Verify that completed transactions, refund handling, webhook retries, and stock reconciliation match the approved provider contract before enabling any paid integration. The app records manual shipping information and uses polling for messages.

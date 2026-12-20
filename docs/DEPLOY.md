# Deploy Retechno to Vercel and Neon

> **WARNING: step 4 permanently erases ALL live data:** every user, listing, order and message.
> The old site also stops working from step 4 until step 5 is finished, so do both in one sitting.

**Not tested yet:** the app was tested on MariaDB and SQLite, but not on PostgreSQL, and the Docker image has never been built. Step 3 is the first PostgreSQL test. Do not skip it.

**Uploaded photos on the live site can disappear** after a restart or a new deploy, because the server does not keep files. The demo photos are part of the image, so they always show. **Run the main demo locally** and use the live site as the public link.

You need PHP 8.2 or newer with `pdo_pgsql` (check with `php -m`), Composer, Git, and access to the Neon and Vercel projects. The commands are for PowerShell. Run them one at a time.

## 1. Get the code and one app key

The new code is already on `main`. If Vercel deployed it automatically, the live site shows errors until steps 4 and 5 are done, because the database still has the old tables. To bring the old site back in the meantime, roll back to the previous deployment in Vercel.

```powershell
git clone https://github.com/prominence26/Retechno.git
cd Retechno
composer install
Copy-Item .env.example .env
php artisan key:generate --show
```

Save the whole key, including `base64:`. The seeder and the live site must use **the same key**, because order addresses are encrypted with it.

Do not use `composer install --no-dev` here. The seeder needs Faker, which is a development package.

## 2. Back up Neon with a branch

In Neon, create two branches from the production branch, with its current data:

- `backup-before-retechno`: the backup. Never change it.
- `rehearsal`: for step 3.

For `rehearsal` and for production, open **Connect**, turn **connection pooling off**, and copy the connection string. This is the direct string. Its host must **not** contain `-pooler`.

## 3. Rehearse on the `rehearsal` branch

Keep the quotes and replace the text inside them.

```powershell
$env:APP_KEY = "KEY_FROM_STEP_1"
$env:DB_CONNECTION = "pgsql"
$env:DB_URL = "REHEARSAL_DIRECT_STRING"
php artisan migrate:fresh --seed
```

Every line must end in `DONE`. If one fails, stop and report the error.

Then try the app on PostgreSQL:

```powershell
npm install
npm run build
php artisan storage:link
php artisan serve
```

Open http://127.0.0.1:8000. Log in as the buyer, search, and place an order. Stop the server with Ctrl+C.

## 4. Erase and seed production, once

> **This erases all live data.** First check that the branch `backup-before-retechno` exists.

In the same PowerShell window:

```powershell
$env:DB_URL = "PRODUCTION_DIRECT_STRING"
php artisan migrate:fresh --seed
```

Run this **once**. Later deploys do not need it.

Then remove the string, so no later command can reach the live database:

```powershell
Remove-Item Env:DB_URL
```

## 5. Set the variables and deploy

In Vercel, set these for **Production**:

| Name | Value |
|---|---|
| `APP_KEY` | the key from step 1 |
| `DB_CONNECTION` | `pgsql` |
| `DB_URL` | the production **direct** string, not the pooler |

Delete the old `DATABASE_URL` and `RETECHO_*` variables. The other settings are in `Dockerfile.vercel`.

Then deploy the latest `main` from the Vercel dashboard. If it was already deployed, redeploy it, because new variables only apply to a new deployment. `vercel.json` tells Vercel to build `Dockerfile.vercel`.

## 6. Check the live site

1. Open the marketplace. The demo photos must show.
2. Log in as `buyer@retechno.test` with password `retechno123`.
3. Open **My orders**, then one order. An error here means that `APP_KEY` in Vercel is not the key from step 1.
4. Log in as `admin@retechno.test` and change its password in **Account settings**. The default password is public in the README.

## If something goes wrong

- **Old site needed back:** in Vercel, roll back to the previous deployment. In Neon, restore the production branch from `backup-before-retechno`. Put the old variables back.
- **Error page:** read the runtime logs in Vercel. Password reset emails are written there too.
- Do not run `migrate:fresh` again to fix a problem.

Never post the app key or a connection string on GitHub or in a group chat.

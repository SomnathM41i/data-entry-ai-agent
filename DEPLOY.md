# Deploying to shared hosting

These steps are written for Hostinger (hPanel), but work on most cPanel
hosts too. You need a plan with **SSH access** and **cron jobs**.

## How it runs without a server process

Shared hosting doesn't let you keep `php artisan queue:work` running. So
uploads are queued in the database, and a cron job runs
`php artisan schedule:run` every minute. That starts a short worker which
reads any waiting biodatas and stops before the next minute.

The result: a biodata starts processing within a minute of upload. The
processing screen keeps polling, so users just see it move on by itself.

## No SSH? Use the deploy page

Step 4 (composer) still needs to happen somewhere: run
`composer install --no-dev --optimize-autoloader` on your computer and
upload the `vendor` folder with the code. Then, instead of step 7's
commands:

1. Set a long random `DEPLOY_KEY` in `.env` (e.g. 48 characters).
2. Open `https://yourdomain.com/deploy` and enter the key.
3. The page checks PHP, extensions, upload limit, folders, database,
   API key and cron, and shows what is missing.
4. Click through: **Create tables → Load dropdown lists → Create admin →
   Speed up**.
5. When done, remove `DEPLOY_KEY` from `.env` and click **Speed up** once
   more. The page then returns 404.

Without `DEPLOY_KEY` the page doesn't exist at all. Wrong keys are
limited to 5 tries per 5 minutes.

## 1. Check the hosting

- PHP **8.2 or newer** (hPanel → Advanced → PHP Configuration)
- PHP extensions: `pdo_mysql`, `mbstring`, `fileinfo`, `zip`, `gd`, `openssl`
- `upload_max_filesize` and `post_max_size` at least **12M**

## 2. Create the database

hPanel → Databases → MySQL. Create a database and user, and note the
name, user and password. Hostinger prefixes them, e.g. `u123_agent`.

## 3. Build on your computer

Node isn't available on shared hosting, so build the CSS/JS locally:

```bash
npm run build
```

This creates `public/build`. It is committed to git, so `git pull` on the
server brings it. After changing CSS or JS, run `npm run build` and commit.

## 4. Upload the code

Upload the project **outside** `public_html`, e.g. to
`/home/u123/data-entry-ai-agent`. Either `git clone` over SSH, or upload a
zip (without `node_modules`, `vendor` and `.env`) and unzip it.

Then over SSH:

```bash
cd ~/data-entry-ai-agent
composer install --no-dev --optimize-autoloader
```

If you uploaded with git, also upload `public/build` (it isn't in git).

## 5. Point the domain at `public/`

Only the `public` folder must be reachable from the web. On Hostinger:

```bash
cd ~/domains/yourdomain.com
mv public_html public_html_old
ln -s ~/data-entry-ai-agent/public public_html
```

If symlinks aren't allowed, point the domain or subdomain's document root
at `data-entry-ai-agent/public` in hPanel instead.

## 6. Configure `.env`

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env`:

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

DB_HOST=localhost
DB_DATABASE=u123_agent
DB_USERNAME=u123_agent
DB_PASSWORD=...

QUEUE_CONNECTION=database
SESSION_DRIVER=file
CACHE_STORE=file
ANTHROPIC_API_KEY=sk-ant-...
```

`APP_DEBUG` must be `false`, or errors would show secrets to users.

## 7. Set up the database and first admin

```bash
php artisan migrate --force
php artisan db:seed --class=LookupSeeder --force
php artisan user:create          # choose role: admin
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Don't run the full `db:seed` in production. It creates the local
`admin@example.com` account with a known password.

## 8. Add the cron job

hPanel → Advanced → Cron Jobs → every minute:

```
cd /home/u123/data-entry-ai-agent && php artisan schedule:run >> /dev/null 2>&1
```

Use the full PHP path if `php` isn't found, e.g. `/usr/bin/php` or
`/opt/alt/php82/usr/bin/php`.

This one entry handles both processing uploads and deleting files older
than `AGENT_RETENTION_DAYS` (daily at 3:00).

## 9. Check it works

1. Open the site and sign in.
2. Upload a biodata. Within about a minute the processing screen should
   move to the review page.
3. If it stays on "Reading", check `storage/logs/laravel.log` and that the
   cron job is running (hPanel shows the last run).

## Updating later

```bash
cd ~/data-entry-ai-agent
git pull                      # or upload the changed files
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Upload a fresh `public/build` if you changed CSS or JS.

## Optional: add biodatas from Claude chat (admins, no API key)

Admins with a Claude Pro (or higher) plan can send biodatas from their own
Claude chat instead of using the API. The site must be online over HTTPS.

1. Sign in as admin → **Connect Claude** → **Create link**. Copy the link
   (shown once).
2. claude.ai → **Settings → Connectors → Add custom connector**. Paste the
   link as the URL.
3. In a new chat, attach a biodata and type "Add this biodata". Claude
   replies with review links.

**Disconnect** or **Make a new link** on the same page stops the old link.
`ANTHROPIC_API_KEY` can stay empty if you only use this route.

## Connecting the matrimonial website database

Saved profiles can also be added as members of the existing matrimonial
site. Add to `.env` (values from that site's `sys_dbconnection.php`):

```
MATRIMONIAL_DB_HOST=
MATRIMONIAL_DB_DATABASE=
MATRIMONIAL_DB_USERNAME=
MATRIMONIAL_DB_PASSWORD="..."   # quote it if it contains #
MATRIMONIAL_SYNC=true
```

Then copy that site's dropdown lists once (and again whenever they change):

```bash
php artisan matrimonial:sync-lists
```

New members are created with `profile_approve = No`, so they appear on the
site only after an admin approves them there. If someone with the same
mobile or email is already registered, that member is linked instead.
Set `MATRIMONIAL_SYNC=false` to stop adding members at any time.

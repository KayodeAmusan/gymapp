# Deployment and recovery

## Layout

Use a separate HTTPS origin for each application. Point the portal document root at Laravel's `public/` directory. Only the contents of that directory should be web accessible. Keep the application, dependencies, private files, logs, backups and environment configuration outside the document root. Give WordPress its own directory and database user.

If a shared host requires a fixed document root, copy the contents of `public/` there, including hidden files. Update the maintenance file, autoloader and bootstrap paths in the deployed `index.php` to use the private Laravel directory. Keep the same build manifest in the private application and public copy. Never replace another site's parent rewrite rules.

## Portal release

1. Create an empty MySQL database and a dedicated user. Back up the database, private uploads, environment and current release before an upgrade. Test restoration on staging.
2. Build with `npm ci` and `npm run build` in a trusted build environment. Include **all** of `public/build/`. Node is not required on the serving host. Keep the previous hashed assets during rollout so open sessions can still load the dashboard and scanner.
3. Configure PHP and the database driver as in [the README](../README.md#run-locally). Make `storage/` and `bootstrap/cache/` writable by the PHP process. Set the CLI and web server to compatible PHP versions.
4. Create the private environment file from [the example](../.env.example) for a new installation. Use `APP_ENV=production`, `APP_DEBUG=false`, the public HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true` and a unique cookie name. Set MySQL connection details, gym defaults, and a working mail transport. Configure database sessions, cache and queues. Production staff sign-ins require a code even if membership email is disabled.
5. Install production dependencies with `composer install --no-dev --prefer-dist --optimize-autoloader`. Generate an application key **only for a new installation**. Preserve the previous key when upgrading. Encrypted member fields and search indexes depend on it.
6. Run the release commands below from the private portal directory. On a new site create the first owner with `php artisan auracle:owner`. Test code delivery, recovery, registration and check-in with controlled accounts.

```sh
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan schedule:list
```

## Scheduled work

Run the Laravel scheduler every minute. Use a supervised database queue worker or a short-lived worker with a non-overlapping lock. Example cPanel cron commands follow. Substitute the host's actual PHP executable and private paths.

```sh
/usr/bin/php /path/to/portal/artisan schedule:run
/usr/bin/flock -n /path/to/private/gym-worker.lock /usr/bin/php /path/to/portal/artisan queue:work database --stop-when-empty --max-time=45 --timeout=25 --tries=4
```

The scheduler checks pending online charges every five minutes, prepares reminders hourly and drains eligible alerts every minute. Monitor failed jobs and provider results. Review [payment reconciliation](payments.md) and [delivery settings](notifications.md) before enabling providers.

## Caching

Laravel serves private portal responses with `private, no-store`. Keep account HTML, APIs, photos, receipts and reset links out of shared caches. The optional [Apache rules](../deploy/portal-assets.htaccess) belong **only** in the public `build/assets/.htaccess` after each build. They allow long-lived caching of fingerprinted JavaScript and CSS. Check the effective headers on the host and keep any reverse proxy consistent with those rules.

## Changing domains

1. Configure DNS, TLS and the intended document roots. Update any host allowlists and HTTPS redirects specific to these two sites.
2. Update the WordPress home and site URLs, including any constants set in private configuration. Review a migration dry run for absolute URLs stored in menus and media. Preserve serialized data and skip GUIDs.
3. Change the portal's `APP_URL`, its website link under Branding and the theme's HTTPS portal URL. Check custom session domains. Rebuild configuration caches and restart long-running workers.
4. Update the provider webhook destinations and any allowed return URLs. Test both membership links, staff login, recovery, assets, receipts and payment returns. Confirm there are no requests to the old host.
5. Keep staging indexing and delivery restrictions until the owner approves launch. Use authentication if staging needs to be private. A noindex directive only requests exclusion from search results.

## Rollback

Retain the prior release, lockfiles, built assets, private files and database snapshot. If a check fails, stop new writes, switch to a schema-compatible version and refresh its caches. Reconcile payments and attendance recorded since the snapshot before considering data restoration. Never run a fresh migration or generate a replacement application key on an existing installation.

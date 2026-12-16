# RavenSRC Panel development

Use PHP 8.2 through 8.5 with the extensions in composer.json (including POSIX), Composer 2, MySQL or MariaDB and Redis. Use Node 26 with npm for the frontend. Work from the repository root. Windows developers should use Linux or WSL for POSIX hooks.

For a **new development checkout** only, copy .env.example to .env, set APP_ENV=local and APP_URL=http://127.0.0.1:8000, and configure a dedicated empty database, Redis and mail. Never generate a replacement key for an existing installation.

```sh
composer install
php artisan key:generate
php artisan migrate --seed
php artisan p:user:make
npm ci
php artisan serve --host=127.0.0.1
```

The MySQL and MariaDB schema files must stay in sync. Laravel looks up the snapshot by connection name. Before the first migration, install the matching command-line client (`mysql` for MySQL or `mariadb` for MariaDB).

Run `npm run dev` in another terminal. Open the Panel at APP_URL. Laravel reads public/hot and uses React Fast Refresh. Stop Vite before testing a production build. Remove a stale public/hot after an interrupted development session. Keep the development server on loopback.

Run `php artisan queue:work --queue=high,standard,low` and `php artisan schedule:work` separately for background jobs. Configure a real Wings node on Linux for server operations.

## Verification

```sh
composer validate --strict
composer audit --locked
vendor/bin/phpunit --bootstrap vendor/autoload.php tests/Unit
npm run tsc
npm run lint
npm test -- --runInBand
npm run build
```

Integration tests recreate the database. Use a dedicated disposable database, a matching mysql CLI on PATH and the testing environment shown in .env.ci with a unique test APP_KEY generated using `php artisan key:generate --show` before running `vendor/bin/phpunit tests/Integration`. Do not use development or production data.

The build writes hashed assets and a manifest to public/build. Ship that whole directory together with the matching Blade templates.

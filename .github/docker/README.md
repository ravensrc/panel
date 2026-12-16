# RavenSRC Panel with Docker

The [example Compose file](../../docker-compose.example.yml) runs the Panel, MariaDB and Redis. Install [Wings](https://github.com/RavenSRC/Wings) separately on each game server host.

## First start

From the repository root on a Linux host with Docker Compose, copy the example to a private local file.

```sh
cp docker-compose.example.yml docker-compose.local.yml
chmod 600 docker-compose.local.yml
```

Edit `docker-compose.local.yml` before starting the containers.

- Replace both database passwords with different random values. Keep the `&db-password` anchor so the Panel uses the same password as MariaDB.
- Set `APP_URL` to the public address without a trailing slash. For built-in HTTPS, use an HTTPS URL, point the domain at this host, allow ports 80 and 443 and set `LE_EMAIL` before the first start.
- Set `APP_TIMEZONE`, `APP_SERVICE_AUTHOR` and `MAIL_FROM_ADDRESS`. Replace the sample SMTP settings with your provider’s host, port, encryption and credentials. The example does not include a mail server.
- To build from this checkout before a registry image is available, replace the Panel service’s `image: ghcr.io/ravensrc/panel:latest` line with `build: .` and leave the database and cache images unchanged.

```sh
docker compose -f docker-compose.local.yml up -d --build
docker compose -f docker-compose.local.yml logs -f panel
```

Startup generates the application key and salt, runs migrations and seeds the database. Once the Panel starts, press Ctrl+C to leave the logs. Create the first administrator and sign in at your configured URL.

```sh
docker compose -f docker-compose.local.yml exec panel php artisan p:user:make
```

## Backups and upgrades

Back up the database, local Compose file, `/srv/ravensrc/var/.env` and `/srv/ravensrc/private` together before upgrading. Keep the original application key to decrypt stored credentials. The private directory holds avatars and egg artwork.

If an older container has no private volume, copy `/app/storage/app/private` out before replacing it. Restore its contents into the new mount with ownership matching the container’s nginx user.

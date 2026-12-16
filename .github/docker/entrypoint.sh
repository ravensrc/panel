#!/bin/ash -e
set -e
cd /app
mkdir -p /app/var /app/storage/app/private
chown nginx:nginx /app/storage/app/private
chmod 750 /app/storage/app/private

mkdir -p /var/log/panel/ /var/log/supervisord/ /var/log/nginx/ /var/log/php7/ \
  && ln -sfn /app/storage/logs/ /var/log/panel/logs

## check for .env file and generate app keys if missing
if [ -f /app/var/.env ]; then
  echo "external vars exist."
  rm -f /app/.env
  ln -s /app/var/.env /app/
else
  echo "external vars don't exist."
  rm -f /app/.env
  # Keep the key and salt out of container logs and publish both in one rename.
  (
    umask 027
    if [ -z "$APP_KEY" ]; then
      APP_KEY=$(php -r 'echo "base64:".base64_encode(random_bytes(32));')
    fi
    if [ -z "$HASHIDS_SALT" ]; then
      HASHIDS_SALT=$(php -r 'echo bin2hex(random_bytes(16));')
    fi
    tmp=$(mktemp /app/var/.env.XXXXXX)
    printf 'APP_KEY=%s\nHASHIDS_SALT=%s\n' "$APP_KEY" "$HASHIDS_SALT" > "$tmp"
    chgrp nginx "$tmp"
    chmod 640 "$tmp"
    mv "$tmp" /app/var/.env
  )
  ln -s /app/var/.env /app/
fi

echo "Checking if https is required."
if [ -f /etc/nginx/http.d/panel.conf ]; then
  echo "Using nginx config already in place."
  if [ "$LE_EMAIL" ]; then
    echo "Checking for cert update"
    certbot certonly -d $(echo $APP_URL | sed 's~http[s]*://~~g')  --standalone -m $LE_EMAIL --agree-tos -n
  else
    echo "No letsencrypt email is set"
  fi
else
  echo "Checking if letsencrypt email is set."
  if [ -z "$LE_EMAIL" ]; then
    echo "No letsencrypt email is set using http config."
    cp .github/docker/default.conf /etc/nginx/http.d/panel.conf
  else
    echo "writing ssl config"
    cp .github/docker/default_ssl.conf /etc/nginx/http.d/panel.conf
    echo "updating ssl config for domain"
    sed -i "s|<domain>|$(echo $APP_URL | sed 's~http[s]*://~~g')|g" /etc/nginx/http.d/panel.conf
    echo "generating certs"
    certbot certonly -d $(echo $APP_URL | sed 's~http[s]*://~~g')  --standalone -m $LE_EMAIL --agree-tos -n
  fi
  echo "Removing the default nginx config"
  rm -f /etc/nginx/http.d/default.conf
fi

if [[ -z $DB_PORT ]]; then
  echo -e "DB_PORT not specified, defaulting to 3306"
  DB_PORT=3306
fi

## check log folder permissions
echo "Checking log folder permissions."
if [ "$(stat -c %U /app/storage/logs)" != "nginx" ]; then
  echo "Fixing log folder permissions."
  chown -R nginx: /app/storage/logs/
fi

## check for DB up before starting the panel
echo "Checking database status."
until nc -z -v -w30 "$DB_HOST" "$DB_PORT"
do
  echo "Waiting for database connection..."
  # wait for 1 seconds before check again
  sleep 1
done

## make sure the db is set up
echo -e "Migrating and Seeding D.B"
php artisan migrate --seed --force

## start cronjobs for the queue
echo -e "Starting cron jobs."
crond -L /var/log/crond -l 5

echo -e "Starting supervisord."
exec "$@"

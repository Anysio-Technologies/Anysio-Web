#!/bin/sh
# Start script of the Anysio Web containers (compose.yaml).
cd /var/www/html || exit 1

# Trust the local mkcert CA (shared with Anysio Hub), so server calls to https://anysio-hub.local verify.
if [ -f /etc/ssl/anysio/mkcert-rootCA.crt ]; then
    cp /etc/ssl/anysio/mkcert-rootCA.crt /usr/local/share/ca-certificates/mkcert-rootCA.crt
    update-ca-certificates >/dev/null 2>&1
fi

# `docker compose exec` runs as root; give storage/ and bootstrap/cache back to www-data (Apache's user).
for dir in storage bootstrap/cache; do
    [ -d "$dir" ] && find "$dir" ! -user www-data -exec chown www-data:www-data {} +
done

exec docker-php-entrypoint "$@"

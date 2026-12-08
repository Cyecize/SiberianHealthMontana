#!/bin/sh
set -eu

APP_DIR="/var/www/html"

# Build MAILER_DSN for Symfony Mailer if not explicitly provided
if [ -n "${MAILER_DSN:-}" ]; then
    RESOLVED_MAILER_DSN="${MAILER_DSN}"
elif [ -n "${MAILER_USER:-}" ] && [ "${MAILER_USER}" != "~" ]; then
    RESOLVED_MAILER_DSN="${MAILER_TRANSPORT:-smtp}://${MAILER_USER}:${MAILER_PASSWORD:-}@${MAILER_HOST:-127.0.0.1}:${MAILER_PORT:-25}"
else
    RESOLVED_MAILER_DSN="${MAILER_TRANSPORT:-smtp}://${MAILER_HOST:-127.0.0.1}:${MAILER_PORT:-25}"
fi

# Generate Symfony parameters.yml from environment variables
cat > "${APP_DIR}/app/config/parameters.yml" <<EOF
parameters:
    database_host: '${DB_HOST:-mysql}'
    database_port: ${DB_PORT:-3306}
    database_name: '${DB_NAME:-sibir_health}'
    database_user: '${DB_USER:-root}'
    database_password: '${DB_PASSWORD:-toor}'
    mailer_transport: '${MAILER_TRANSPORT:-smtp}'
    mailer_host: '${MAILER_HOST:-127.0.0.1}'
    mailer_port: ${MAILER_PORT:-25}
    mailer_user: ${MAILER_USER:-~}
    mailer_password: ${MAILER_PASSWORD:-~}
    mailer_dsn: '${RESOLVED_MAILER_DSN}'
    secret: '${APP_SECRET:-ChangeMeToASecretToken}'
    delivery_price: ${DELIVERY_PRICE:-5}
EOF

# Seed persistent content directory on first run if empty
mkdir -p "${APP_DIR}/web/content" "${APP_DIR}/web/temp-files/temp-uploads" "${APP_DIR}/web/temp-files/temp-outputs"
if [ -d /usr/local/share/app-seed/content ] && [ -z "$(ls -A "${APP_DIR}/web/content" 2>/dev/null)" ]; then
    cp -a /usr/local/share/app-seed/content/. "${APP_DIR}/web/content/"
fi
mkdir -p "${APP_DIR}/web/content/banners" "${APP_DIR}/web/content/categories" "${APP_DIR}/web/content/galleries"

# Ensure writable runtime directories (Symfony 3.4 may resolve sessions under both var/ and app/var/)
mkdir -p "${APP_DIR}/var/cache/prod" "${APP_DIR}/var/logs" "${APP_DIR}/var/sessions/prod" "${APP_DIR}/app/var/sessions/prod"
chown -R www-data:www-data "${APP_DIR}/var" "${APP_DIR}/app/var" "${APP_DIR}/web/content" "${APP_DIR}/web/temp-files" "${APP_DIR}/app/config/parameters.yml"

# Clear and warm prod cache as www-data so container restarts pick up .env changes
rm -rf "${APP_DIR}/var/cache/prod/"*
su -s /bin/sh www-data -c "php ${APP_DIR}/bin/console cache:warmup --env=prod --no-debug" || true

exec apache2-foreground

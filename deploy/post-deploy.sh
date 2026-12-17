#!/usr/bin/env bash
#
# Runs on the Hostinger server after the files are uploaded.
# Usage: post-deploy.sh <app dir> <public dir> <site url>
#
# The workflow log is public, so nothing here prints configuration values.

set -euo pipefail

APP_DIR="$1"
PUBLIC_DIR="$2"
SITE_URL="$3"

# The command line may default to an older PHP than the website uses
PHP=php
[ -x /opt/alt/php84/usr/bin/php ] && PHP=/opt/alt/php84/usr/bin/php
$PHP -r 'exit(PHP_VERSION_ID >= 80401 ? 0 : 1);' || { echo "PHP 8.4.1 or newer is required, found $($PHP -r 'echo PHP_VERSION;')"; exit 1; }

cd "$APP_DIR"

mkdir -p storage/app/private storage/app/public storage/framework/{views,cache/data,sessions} storage/logs bootstrap/cache

# Artisan has to agree with the website about where public files are. An older
# deploy left a separate public/ folder here; it is set aside, not deleted.
if [ ! -L public ]; then
    if [ -e public ]; then
        mv public "storage/app/private/old-public-$(date +%Y%m%d%H%M%S)"
    fi
fi
# Replaces the link when the site has moved to another folder
ln -sfn "$PUBLIC_DIR" public

# A debug page shows source code and configuration to anyone who causes an error
set_env() {
    if grep -q "^$1=" .env; then
        sed -i "s|^$1=.*|$1=$2|" .env
    else
        printf '\n%s=%s\n' "$1" "$2" >> .env
    fi
}
set_env APP_DEBUG false
set_env APP_ENV production
set_env APP_URL "$SITE_URL"
# Cookies belong to this exact host. A fixed domain breaks sign-in after a move
# and would share them with other sites under the same domain.
set_env SESSION_DOMAIN null

if grep -q '^APP_KEY=$' .env; then
    $PHP artisan key:generate --force
fi

# Cached files from the previous release may name packages that are gone
rm -f bootstrap/cache/config.php bootstrap/cache/routes-*.php bootstrap/cache/events.php

# Never migrate without a backup. With nothing to migrate, a failed backup is
# only a warning.
if ! $PHP artisan ledger:backup; then
    if ! $PHP artisan migrate:status --pending=1 > /dev/null; then
        echo "Migrations are pending but the database backup failed. Stopping."
        exit 1
    fi
    echo "Warning: the database backup failed. There is nothing to migrate, so continuing."
fi

$PHP artisan migrate --force
$PHP artisan config:cache
$PHP artisan route:cache
$PHP artisan view:cache

if [ ! -e "$PUBLIC_DIR/storage" ]; then
    $PHP artisan storage:link || echo "Warning: could not create the storage link."
fi

chmod -R u+rwX,g+rwX storage bootstrap/cache
echo "Deploy finished."

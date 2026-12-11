#!/bin/sh
set -e
php artisan package:discover --ansi || true
php artisan migrate --force
if [ "$SEED_DEMO" = "true" ]; then php artisan db:seed --force; fi
exec apache2-foreground
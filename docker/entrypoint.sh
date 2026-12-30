#!/bin/sh
set -e

# Cache at start, not at build, so secrets from the environment never enter the image.
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"

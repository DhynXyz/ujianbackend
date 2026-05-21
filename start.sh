#!/bin/bash

# Make directories writable
chmod -R 777 storage bootstrap/cache

# Create storage symlink
rm -rf public/storage
php artisan storage:link 2>/dev/null || true

# Run migrations (fresh if first time, otherwise just pending)
php artisan migrate:fresh --seed --force 2>/dev/null
if [ $? -ne 0 ]; then
    php artisan migrate --force 2>/dev/null || true
fi

# Clear any cached config
php artisan config:clear 2>/dev/null || true

# Start Apache
exec vendor/bin/heroku-php-apache2 public/

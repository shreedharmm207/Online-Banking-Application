#!/bin/sh
set -e

PORT="${PORT:-10000}"

# Configure Apache to listen on the dynamic PORT provided by Render
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure sessions directory exists and is writable by www-data
mkdir -p /var/www/html/sessions
chown -R www-data:www-data /var/www/html/sessions
chmod 775 /var/www/html/sessions

exec apache2-foreground

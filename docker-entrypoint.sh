#!/bin/sh
set -eu

PORT="${PORT:-80}"

sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

mkdir -p /var/www/html/uploads/resumes
chown -R www-data:www-data /var/www/html/uploads

exec apache2-foreground

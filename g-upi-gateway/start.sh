#!/bin/sh
PORT="${PORT:-80}"
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
D="${GUPI_DATA_DIR:-/var/data}"
mkdir -p "$D/uploads"
chown -R www-data:www-data "$D"
rm -rf /var/www/html/uploads
ln -s "$D/uploads" /var/www/html/uploads
export GUPI_DATA_DIR="$D"
echo "SetEnv GUPI_DATA_DIR $D" > /etc/apache2/conf-enabled/gupi-env.conf
[ -n "$GOOGLE_CLIENT_ID" ] && echo "SetEnv GOOGLE_CLIENT_ID $GOOGLE_CLIENT_ID" >> /etc/apache2/conf-enabled/gupi-env.conf
[ -n "$GOOGLE_CLIENT_SECRET" ] && echo "SetEnv GOOGLE_CLIENT_SECRET $GOOGLE_CLIENT_SECRET" >> /etc/apache2/conf-enabled/gupi-env.conf
exec apache2-foreground

#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-8080}"

cat > /etc/apache2/ports.conf <<EOF
Listen ${PORT}
EOF

cat > /etc/apache2/sites-available/000-default.conf <<EOF
ServerName localhost
<VirtualHost *:${PORT}>
    DocumentRoot /var/www/html
    <Directory /var/www/html>
        Options -Indexes
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
EOF

mkdir -p /var/www/html/storage/sessions /var/www/html/uploads
chown -R www-data:www-data /var/www/html/storage /var/www/html/uploads

if [[ -n "${MYSQLHOST:-}" ]]; then
    php /var/www/html/tools/init-db.php || true
fi

exec apache2-foreground

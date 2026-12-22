#!/usr/bin/env bash
set -euo pipefail

# Puerto dinámico desde variable de entorno PORT (EasyPanel / por defecto 80)
PORT="${PORT:-80}"

# Configurar Apache para escuchar en 0.0.0.0:${PORT}
sed -ri "s/Listen [0-9]+/Listen 0.0.0.0:${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:([0-9]+)>/<VirtualHost 0.0.0.0:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Asegurar carpeta persistente de uploads y permisos para www-data
mkdir -p /var/www/html/wp-content/uploads/mi-vector/designs \
         /var/www/html/wp-content/uploads/mi-vector/customer-uploads \
         /var/www/html/wp-content/uploads/mi-vector/elements
chown -R www-data:www-data /var/www/html/wp-content/uploads

exec apache2-foreground

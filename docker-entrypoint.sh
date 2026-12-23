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

# Asegurar .htaccess en raíz (/) en lugar de /wordpress/ de XAMPP local
cat > /var/www/html/.htaccess <<'EOF'
# BEGIN WordPress
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>
# END WordPress
EOF
chown www-data:www-data /var/www/html/.htaccess

exec apache2-foreground

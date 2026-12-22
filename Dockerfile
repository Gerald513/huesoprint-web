FROM php:8.2-apache

# Instalar dependencias del sistema y extensiones PHP necesarias para WordPress + WooCommerce + Mi Imprenta
RUN apt-get update && apt-get install -y --no-install-recommends \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libwebp-dev \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    libxml2-dev \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        mysqli \
        pdo_mysql \
        gd \
        zip \
        intl \
        mbstring \
        exif \
        opcache \
    && rm -rf /var/lib/apt/lists/*

# Habilitar módulos Apache requeridos (permalinks WooCommerce + cabeceras CSP/seguridad)
RUN a2enmod rewrite headers expires

# Permitir .htaccess en el DocumentRoot de WordPress
RUN printf '<Directory /var/www/html>\n\tOptions Indexes FollowSymLinks\n\tAllowOverride All\n\tRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/wordpress-htaccess.conf \
    && a2enconf wordpress-htaccess

# Límites PHP adecuados para archivos de imprenta (AI, PDF, PSD, SVG, PNG)
RUN printf 'file_uploads = On\nmemory_limit = 256M\nupload_max_filesize = 150M\npost_max_size = 160M\nmax_execution_time = 300\n' > /usr/local/etc/php/conf.d/huesoprint-uploads.ini

WORKDIR /var/www/html

# Copiar el proyecto WordPress (excluyendo uploads/secretos vía .dockerignore)
COPY . /var/www/html/

# Preparar entrypoint (normalizando saltos de línea LF por si se editó en Windows)
RUN sed -i 's/\r$//' /var/www/html/docker-entrypoint.sh \
    && chmod +x /var/www/html/docker-entrypoint.sh \
    && mkdir -p /var/www/html/wp-content/uploads \
    && chown -R www-data:www-data /var/www/html/wp-content

EXPOSE 80

ENTRYPOINT ["/var/www/html/docker-entrypoint.sh"]

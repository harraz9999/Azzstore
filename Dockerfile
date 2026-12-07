FROM php:8.2-apache

# Pasang sambungan PHP yang diperlukan oleh Azzstore (PDO MySQL & GD) serta modul Apache (.htaccess & headers)
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev \
        libjpeg62-turbo-dev \
        libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) pdo pdo_mysql gd \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Pastikan Apache membaca peraturan keselamatan .htaccess dalam /var/www/html
RUN sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

WORKDIR /var/www/html
COPY . /var/www/html/

# Sediakan folder simpanan fail dengan kebenaran www-data
RUN mkdir -p /var/www/html/uploads/catalog /var/www/html/uploads/subcat /var/www/html/config \
    && chown -R www-data:www-data /var/www/html/uploads /var/www/html/config

EXPOSE 80

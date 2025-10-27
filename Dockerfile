FROM php:8.3-apache

ENV TZ=Asia/Jakarta
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        tzdata \
        libpq-dev \
        unzip git \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-install pdo pdo_pgsql

RUN a2enmod rewrite

RUN { \
  echo '<Directory /var/www/html/>'; \
  echo '  AllowOverride All'; \
  echo '  Options Indexes FollowSymLinks'; \
  echo '  Require all granted'; \
  echo '</Directory>'; \
} > /etc/apache2/conf-available/override.conf \
 && a2enconf override

# Set DocumentRoot to php/src
RUN sed -i 's|/var/www/html|/var/www/html/php/src|g' /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

EXPOSE 80
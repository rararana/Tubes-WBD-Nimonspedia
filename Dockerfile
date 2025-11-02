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

RUN echo "Alias /images /var/www/html/public/images" >> /etc/apache2/sites-available/000-default.conf
RUN echo "Alias /fonts /var/www/html/public/fonts" >> /etc/apache2/sites-available/000-default.conf

RUN { \
  echo '<Directory /var/www/html/src>'; \
  echo '  AllowOverride All'; \
  echo '  Options Indexes FollowSymLinks'; \
  echo '  Require all granted'; \
  echo '</Directory>'; \
} > /etc/apache2/conf-available/src-override.conf \
  && a2enconf src-override

RUN { \
  echo '<Directory /var/www/html/public>'; \
  echo '  Options Indexes FollowSymLinks'; \
  echo '  Require all granted'; \
  echo '</Directory>'; \
} > /etc/apache2/conf-available/public-override.conf \
  && a2enconf public-override

RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/src|g' /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

EXPOSE 80
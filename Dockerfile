FROM php:8.3-apache

RUN pecl install redis && docker-php-ext-enable redis

RUN echo "session.save_handler = redis" >> /usr/local/etc/php/conf.d/docker-php-ext-redis.ini \
    && echo "session.save_path = tcp://redis:6379" >> /usr/local/etc/php/conf.d/docker-php-ext-redis.ini \
    && echo "session.serialize_handler = php_serialize" >> /usr/local/etc/php/conf.d/docker-php-ext-redis.ini

ENV TZ=Asia/Jakarta
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
       tzdata \
       libpq-dev \
       unzip git \
       libpng-dev \
       libjpeg-dev \
       libwebp-dev \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-configure gd --with-jpeg --with-webp
RUN docker-php-ext-install pdo pdo_pgsql gd

RUN a2enmod rewrite

RUN echo "Alias /service-worker.js /var/www/html/public/service-worker.js" >> /etc/apache2/sites-available/000-default.conf
RUN echo "Alias /public /var/www/html/src/public" >> /etc/apache2/sites-available/000-default.conf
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

# Install curl for health checks
RUN apt-get update && apt-get install -y curl && rm -rf /var/lib/apt/lists/*

EXPOSE 80

# Create entrypoint script that installs composer dependencies on startup
RUN echo '#!/bin/bash' > /usr/local/bin/docker-entrypoint.sh && \
    echo 'set -e' >> /usr/local/bin/docker-entrypoint.sh && \
    echo 'echo "Waiting for Meilisearch..."' >> /usr/local/bin/docker-entrypoint.sh && \
    echo 'for i in {1..30}; do' >> /usr/local/bin/docker-entrypoint.sh && \
    echo '  if curl -f http://meilisearch:7700/health > /dev/null 2>&1; then' >> /usr/local/bin/docker-entrypoint.sh && \
    echo '    echo "Meilisearch is ready, syncing products..."' >> /usr/local/bin/docker-entrypoint.sh && \
    echo '    php /var/www/html/src/utils/sync-meilisearch.php || true' >> /usr/local/bin/docker-entrypoint.sh && \
    echo '    break' >> /usr/local/bin/docker-entrypoint.sh && \
    echo '  fi' >> /usr/local/bin/docker-entrypoint.sh && \
    echo '  echo "Waiting for Meilisearch... ($i/30)"' >> /usr/local/bin/docker-entrypoint.sh && \
    echo '  sleep 2' >> /usr/local/bin/docker-entrypoint.sh && \
    echo 'done' >> /usr/local/bin/docker-entrypoint.sh && \
    echo 'exec apache2-foreground' >> /usr/local/bin/docker-entrypoint.sh && \
    chmod +x /usr/local/bin/docker-entrypoint.sh

ENTRYPOINT ["docker-entrypoint.sh"]
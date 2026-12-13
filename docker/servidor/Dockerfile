# NODO SERVIDOR: Apache + PHP 8.3 + PDO PostgreSQL
FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers

# DocumentRoot = public/ (config, models, controllers y views quedan fuera del alcance web)
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf

# Endurecimiento: no revelar versiones del SERVIDOR ni detalles de errores al CLIENTE
RUN { \
      echo 'ServerTokens Prod'; \
      echo 'ServerSignature Off'; \
      echo 'Header always set X-Content-Type-Options "nosniff"'; \
      echo 'Header always set X-Frame-Options "DENY"'; \
      echo 'Header always set Referrer-Policy "same-origin"'; \
    } > /etc/apache2/conf-available/security-hardening.conf \
    && a2enconf security-hardening \
    && { \
      echo 'expose_php = Off'; \
      echo 'display_errors = Off'; \
      echo 'log_errors = On'; \
      echo 'session.use_strict_mode = 1'; \
    } > /usr/local/etc/php/conf.d/security.ini

COPY config/ /var/www/html/config/
COPY models/ /var/www/html/models/
COPY controllers/ /var/www/html/controllers/
COPY helpers/ /var/www/html/helpers/
COPY views/ /var/www/html/views/
COPY public/ /var/www/html/public/

# El código es de root y solo lectura para www-data: un proceso web comprometido no puede reescribirlo
RUN chown -R root:root /var/www/html && chmod -R a+rX,go-w /var/www/html

EXPOSE 80

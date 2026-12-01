FROM php:8.3-apache

# Install the extensions used by the PHP storefront and legacy admin.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install -j"$(nproc)" mysqli pdo_mysql mbstring \
    && rm -rf /var/lib/apt/lists/* \
    && php -r 'foreach (["mysqli","pdo_mysql","mbstring","fileinfo"] as $ext) { if (!extension_loaded($ext)) { fwrite(STDERR, "Missing extension: $ext\n"); exit(1); } }'

RUN a2dismod mpm_event mpm_worker \
    && a2enmod mpm_prefork rewrite headers setenvif

# Preserve the application's .htaccess restrictions and serve over Railway's
# TLS-terminating proxy. Apache listens on port 80.
COPY deploy/apache-banhang.conf /etc/apache2/conf-available/banhang.conf
RUN a2enconf banhang \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && apache2ctl configtest

WORKDIR /var/www/html
COPY . /var/www/html/

# Keep the CLI-only bootstrap and sanitized catalog outside the web root.
RUN mkdir -p /opt/banhang-bootstrap \
    && mv deploy/bootstrap.php deploy/bootstrap-statements.json /opt/banhang-bootstrap/

# Only the existing upload directories should be writable by PHP.
RUN mkdir -p admin/modules/quanlysp/uploads admin/modules/quanlybaiviet/uploads \
    && chown -R www-data:www-data admin/modules/quanlysp/uploads admin/modules/quanlybaiviet/uploads \
    && chmod 755 admin/modules/quanlysp/uploads admin/modules/quanlybaiviet/uploads

ENV PORT=80
EXPOSE 80
CMD ["apache2-foreground"]

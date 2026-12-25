FROM php:8.3-fpm

RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev nginx-light \
    && docker-php-ext-install -j"$(nproc)" mysqli pdo_mysql mbstring \
    && rm -rf /var/lib/apt/lists/* \
    && php -r 'foreach (["mysqli","pdo_mysql","mbstring","fileinfo"] as $ext) { if (!extension_loaded($ext)) exit(1); }'

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf "upload_max_filesize=3M\npost_max_size=8M\n" > "$PHP_INI_DIR/conf.d/zz-banhang-upload.ini" \
    && printf '[www]\nlisten = 127.0.0.1:9000\nclear_env = no\n' > /usr/local/etc/php-fpm.d/zz-banhang.conf

COPY deploy/nginx-banhang.conf /etc/nginx/sites-available/default
COPY deploy/start.sh /usr/local/bin/banhang-start
RUN chmod 755 /usr/local/bin/banhang-start \
    && nginx -t \
    && php-fpm -t

WORKDIR /var/www/html
COPY . /var/www/html/
RUN php -l deploy/catalog-specifications.php && php -l deploy/catalog-expansion.php && php deploy/catalog-download.php
RUN php deploy/font-download.php
RUN php -l local_env.php && php -l admin_identity.php && php -l deploy/bootstrap.php && php -l app.php && php -l support_service.php && php -l chat_service.php && php -l api.php && php -l pages/support_widget.php && php -l admin/index.php && php -l index.php && php -l pages/electro.php && php -l pages/main.php && php -l pages/header.php && php -l pages/footer.php \
    && php deploy/test-storefront-redirects.php
RUN mkdir -p /opt/banhang-bootstrap \
    && cp admin_identity.php /opt/banhang-bootstrap/ \
    && mv deploy/bootstrap.php deploy/bootstrap-statements.json deploy/catalog-expansion.php deploy/catalog-expansion.json deploy/catalog-specifications.php deploy/catalog-specifications.json /opt/banhang-bootstrap/ \
    && mkdir -p admin/modules/quanlysp/uploads admin/modules/quanlybaiviet/uploads \
    && chown -R www-data:www-data admin/modules/quanlysp/uploads admin/modules/quanlybaiviet/uploads \
    && chmod 755 admin/modules/quanlysp/uploads admin/modules/quanlybaiviet/uploads

ENV PORT=80
EXPOSE 80
CMD ["/usr/local/bin/banhang-start"]

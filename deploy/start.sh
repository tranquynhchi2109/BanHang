#!/bin/sh
set -eu
# A Railway volume is mounted separately from the application image.
# Preserve bundled files, never overwrite an existing uploaded filename.
if [ -d /data ]; then
    for kind in quanlysp quanlybaiviet; do
        original="/var/www/html/admin/modules/$kind/uploads"
        target="/data/$kind"
        mkdir -p "$target"
        if [ ! -L "$original" ]; then
            cp -an "$original/." "$target/"
            rm -rf "$original"
            ln -s "$target" "$original"
        fi
        chown -R www-data:www-data "$target"
        chmod 755 "$target"
    done
    mkdir -p /data/sessions
    chown www-data:www-data /data/sessions
    chmod 700 /data/sessions
    printf 'session.save_path = "/data/sessions"\n' > "$PHP_INI_DIR/conf.d/zz-banhang-session.ini"
    echo "Persistent upload and session directories ready."
fi
nginx -t
php-fpm -t
php-fpm -D
exec nginx -g 'daemon off;'

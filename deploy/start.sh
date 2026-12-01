#!/bin/sh
set -eu
nginx -t
php-fpm -t
php-fpm -D
exec nginx -g 'daemon off;'

#!/bin/sh
set -e

php-fpm --daemonize

# Queue worker for click counting; restarts if it exits.
(while true; do php /var/www/html/artisan queue:work --sleep=3 --tries=3 --max-time=3600 || sleep 5; done) &

exec nginx -g 'daemon off;'

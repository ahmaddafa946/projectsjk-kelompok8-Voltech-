#!/usr/bin/env bash
set -euo pipefail

if [ -x /usr/sbin/nrpe ] && [ -f /etc/nagios/nrpe.cfg ]; then
    rm -f /tmp/nrpe.pid
    /usr/sbin/nrpe -c /etc/nagios/nrpe.cfg -d || true
fi

mkdir -p /var/www/html/uploads/incidents
chown -R www-data:www-data /var/www/html/uploads 2>/dev/null || chmod -R 0777 /var/www/html/uploads 2>/dev/null || true

exec docker-php-entrypoint "$@"

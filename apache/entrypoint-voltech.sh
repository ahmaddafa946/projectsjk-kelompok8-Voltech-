#!/usr/bin/env bash
set -euo pipefail

if [ -x /usr/sbin/nrpe ] && [ -f /etc/nagios/nrpe.cfg ]; then
    rm -f /tmp/nrpe.pid
    /usr/sbin/nrpe -c /etc/nagios/nrpe.cfg -d || true
fi

exec docker-php-entrypoint "$@"

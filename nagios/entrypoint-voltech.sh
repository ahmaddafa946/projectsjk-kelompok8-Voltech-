#!/usr/bin/env bash
set -euo pipefail

NAG_CFG="/opt/nagios/etc/nagios.cfg"
RES_CFG="/opt/nagios/etc/resource.cfg"
LOCALHOST_CFG="/opt/nagios/etc/objects/localhost.cfg"

mkdir -p /opt/nagios/etc/objects/custom

if ! grep -q "^cfg_dir=/opt/nagios/etc/objects/custom" "$NAG_CFG"; then
    echo "cfg_dir=/opt/nagios/etc/objects/custom" >> "$NAG_CFG"
fi

if [ -f "$LOCALHOST_CFG" ]; then
    sed -i 's|check_command[[:space:]]*check_http$|check_command                   check_http!-e "HTTP/1.1 200,HTTP/1.1 401"|g' "$LOCALHOST_CFG" || true
fi

cat > "$RES_CFG" <<EORES
\$USER1\$=/opt/nagios/libexec
\$USER3\$=${NAGIOS_MYSQL_USER:-nagios}
\$USER4\$=${NAGIOS_MYSQL_PASSWORD:-}
EORES

chown nagios:nagios "$RES_CFG"
chmod 600 "$RES_CFG"

exec /usr/local/bin/start_nagios

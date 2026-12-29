#!/usr/bin/env bash
set -euo pipefail

rm -f /tmp/chargekita_db_ready

if [ -x /usr/sbin/nrpe ] && [ -f /etc/nagios/nrpe.cfg ]; then
    rm -f /tmp/nrpe.pid
    /usr/sbin/nrpe -c /etc/nagios/nrpe.cfg -d || true
fi

bootstrap_chargekita_db() {
    local tries=0
    while [ "$tries" -lt 60 ]; do
        if healthcheck.sh --connect --innodb_initialized >/dev/null 2>&1; then
            break
        fi
        tries=$((tries + 1))
        sleep 2
    done

    if ! healthcheck.sh --connect --innodb_initialized >/dev/null 2>&1; then
        echo "[ChargeKita DB Bootstrap] MariaDB belum siap setelah batas waktu tunggu." >&2
        return 1
    fi

    local db_name="${MARIADB_DATABASE:-chargekita}"
    local app_user="${MARIADB_USER:-appuser}"
    local app_pass="${MARIADB_PASSWORD:-}"
    local nag_user="${NAGIOS_MYSQL_USER:-nagios}"
    local nag_pass="${NAGIOS_MYSQL_PASSWORD:-}"
    local esc_app_pass="${app_pass//\'/\'\'}"
    local esc_nag_pass="${nag_pass//\'/\'\'}"

    mariadb -u root -p"${MARIADB_ROOT_PASSWORD}" <<EOSQL
CREATE DATABASE IF NOT EXISTS \`${db_name}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
CREATE DATABASE IF NOT EXISTS \`${db_name}_test\` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
EOSQL

    if [ -n "${app_pass}" ]; then
        mariadb -u root -p"${MARIADB_ROOT_PASSWORD}" <<EOSQL
CREATE USER IF NOT EXISTS '${app_user}'@'%' IDENTIFIED BY '${esc_app_pass}';
ALTER USER '${app_user}'@'%' IDENTIFIED BY '${esc_app_pass}';
GRANT ALL PRIVILEGES ON \`${db_name}\`.* TO '${app_user}'@'%';
GRANT ALL PRIVILEGES ON \`${db_name}_test\`.* TO '${app_user}'@'%';
EOSQL
    fi

    if [ -n "${nag_pass}" ]; then
        mariadb -u root -p"${MARIADB_ROOT_PASSWORD}" <<EOSQL
CREATE USER IF NOT EXISTS '${nag_user}'@'%' IDENTIFIED BY '${esc_nag_pass}';
ALTER USER '${nag_user}'@'%' IDENTIFIED BY '${esc_nag_pass}';
GRANT USAGE, PROCESS, REPLICATION CLIENT ON *.* TO '${nag_user}'@'%';
EOSQL
    fi

    mariadb -u root -p"${MARIADB_ROOT_PASSWORD}" -e "FLUSH PRIVILEGES;"

    mariadb -u root -p"${MARIADB_ROOT_PASSWORD}" "${db_name}" < /opt/chargekita-db/schema/01_schema.sql

    for mig in /opt/chargekita-db/migrations/*.sql; do
        if [ -f "$mig" ]; then
            mariadb -u root -p"${MARIADB_ROOT_PASSWORD}" "${db_name}" < "$mig"
        fi
    done

    local station_count
    station_count=$(mariadb -N -s -u root -p"${MARIADB_ROOT_PASSWORD}" "${db_name}" -e "SELECT COUNT(*) FROM stasiun;" 2>/dev/null || echo "0")
    if [ "${station_count}" = "0" ]; then
        echo "[ChargeKita DB Bootstrap] Mengisi seed awal database ${db_name}..."
        mariadb -u root -p"${MARIADB_ROOT_PASSWORD}" "${db_name}" < /opt/chargekita-db/seed/02_seed.sql
    else
        echo "[ChargeKita DB Bootstrap] Data persistent terdeteksi (${station_count} stasiun). Melewati seed ulang."
    fi

    touch /tmp/chargekita_db_ready
}

bootstrap_chargekita_db &

exec docker-entrypoint.sh "$@"

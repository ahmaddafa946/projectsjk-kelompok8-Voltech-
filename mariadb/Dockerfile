FROM mariadb:12.3

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        nagios-nrpe-server \
        monitoring-plugins-basic \
    && rm -rf /var/lib/apt/lists/*

COPY nrpe.cfg /etc/nagios/nrpe.cfg
COPY schema/ /opt/chargekita-db/schema/
COPY seed/ /opt/chargekita-db/seed/
COPY migrations/ /opt/chargekita-db/migrations/
COPY entrypoint-voltech.sh /usr/local/bin/entrypoint-voltech.sh

RUN sed -i 's/\r$//' /etc/nagios/nrpe.cfg /usr/local/bin/entrypoint-voltech.sh \
    && find /opt/chargekita-db -type f -name "*.sql" -exec sed -i 's/\r$//' {} + \
    && chmod 755 /usr/local/bin/entrypoint-voltech.sh

ENTRYPOINT ["/usr/local/bin/entrypoint-voltech.sh"]
CMD ["mariadbd"]

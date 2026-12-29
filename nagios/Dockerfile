FROM jasonrivers/nagios:4.5.7

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        curl \
        monitoring-plugins-standard \
    && if [ -x /usr/lib/nagios/plugins/check_mysql ] && [ ! -e /opt/nagios/libexec/check_mysql ]; then \
        ln -s /usr/lib/nagios/plugins/check_mysql /opt/nagios/libexec/check_mysql; \
       fi \
    && if [ -x /usr/lib/nagios/plugins/check_mysql_query ] && [ ! -e /opt/nagios/libexec/check_mysql_query ]; then \
        ln -s /usr/lib/nagios/plugins/check_mysql_query /opt/nagios/libexec/check_mysql_query; \
       fi \
    && rm -rf /var/lib/apt/lists/*

COPY entrypoint-voltech.sh /usr/local/bin/entrypoint-voltech.sh

RUN sed -i 's/\r$//' /usr/local/bin/entrypoint-voltech.sh \
    && chmod 755 /usr/local/bin/entrypoint-voltech.sh

CMD ["/usr/local/bin/entrypoint-voltech.sh"]

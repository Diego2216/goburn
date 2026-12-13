FROM ubuntu:24.04
RUN apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends \
    bash ca-certificates curl diffutils git mysql-client-core-8.0 mysql-server-core-8.0 \
    php8.3-cli php8.3-curl php8.3-mbstring php8.3-mysql python3 tar \
    && rm -rf /var/lib/apt/lists/* \
    && php -r 'exit(extension_loaded("pdo_mysql") ? 0 : 1);' \
    && /usr/sbin/mysqld --no-defaults --version
ENV PATH="/usr/sbin:/usr/bin:/sbin:/bin" HOME=/tmp PYTHONDONTWRITEBYTECODE=1
USER 1000:1000
WORKDIR /tmp
ENTRYPOINT ["bash","/qa/isolated.sh","--snapshot"]

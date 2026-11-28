FROM php:8.3-cli-alpine

RUN apk add --no-cache postgresql-libs \
    && apk add --no-cache --virtual .build-deps postgresql-dev $PHPIZE_DEPS \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql \
    && apk del .build-deps

COPY docker/cron/crontab /etc/crontabs/root
COPY docker/cron/entrypoint.sh /usr/local/bin/cron-entrypoint.sh

# Pliki z Windowsa mogą mieć końce linii CRLF – sh i crond ich nie zrozumieją
RUN sed -i 's/\r$//' /etc/crontabs/root /usr/local/bin/cron-entrypoint.sh \
    && chmod 0600 /etc/crontabs/root \
    && chmod +x /usr/local/bin/cron-entrypoint.sh

WORKDIR /app

ENTRYPOINT ["/usr/local/bin/cron-entrypoint.sh"]

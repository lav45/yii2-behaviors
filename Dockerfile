FROM alpine:3.22

ENV COMPOSER_HOME=/var/www/.composer
ENV COMPOSER_ROOT_VERSION=dev-master

RUN <<CMD
    set -eux
    apk upgrade --no-cache --available
    apk add --no-cache \
        openssl \
        sqlite \
        icu-data-full \
        php82 \
        php82-phar \
        php82-curl \
        php82-openssl \
        php82-iconv \
        php82-zip \
        php82-ctype \
        php82-intl \
        php82-mbstring \
        php82-pdo_sqlite \
        php82-dom \
        php82-tokenizer \
        php82-xml \
        php82-xmlwriter \
        php82-pecl-xdebug

    ln -s /usr/bin/php82 /usr/bin/php
    ln -s /etc/php82 /etc/php

    wget https://getcomposer.org/installer -O - | php -- --with-openssl --install-dir=/usr/local/bin --filename=composer
CMD

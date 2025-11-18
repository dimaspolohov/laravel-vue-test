FROM php:8.1-fpm-alpine

ARG NODE_VERSION=20
ARG WWWGROUP
ARG UID=1000        # default UID for the application user
ARG GID=1000        # default GID for the application group

WORKDIR /var/www/html

ENV TZ=UTC

# set timezone
RUN ln -snf /usr/share/zoneinfo/$TZ /etc/localtime && echo $TZ > /etc/timezone

# install required packages
RUN apk add --no-cache \
    curl \
    ca-certificates \
    zip \
    unzip \
    git \
    supervisor \
    libcap \
    libpng-dev \
    shadow \
    bind-tools \
    nodejs \
    npm \
    yarn \
    mysql-client \
    linux-headers \
    libxml2-dev \
    oniguruma-dev \
    icu-dev \
    zlib-dev \
    libzip-dev \
    bash \
    imagemagick \
    imagemagick-dev

# install PHP extensions and PECL packages
RUN apk add --no-cache --virtual .build-deps \
    $PHPIZE_DEPS \
    && pecl install xdebug \
    && pecl install redis \
    && pecl install imagick \
    && docker-php-ext-install zip pdo pdo_mysql gd bcmath soap intl mbstring exif pcntl \
    && docker-php-ext-enable redis xdebug imagick \
    && apk del .build-deps

# install Composer globally
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# allow PHP to bind to privileged ports
RUN setcap "cap_net_bind_service=+ep" /usr/local/bin/php

# create system group and user with matching UID/GID
RUN addgroup -g $GID sail && \
    adduser -D -s /bin/bash -G sail -u $UID sail

# create directory for Supervisord logs
RUN mkdir -p /var/log/supervisor

# copy configuration files
COPY start-container /usr/local/bin/start-container
COPY supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY php.ini /usr/local/etc/php/conf.d/99-sail.ini

# make start script executable
RUN chmod +x /usr/local/bin/start-container

# switch to application user
USER sail

EXPOSE 8000

ENTRYPOINT ["start-container"]


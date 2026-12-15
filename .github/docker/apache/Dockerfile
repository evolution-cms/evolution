# Apache with mod_php: PHP runs inside the web server process. ../Dockerfile
# puts the CMS on top, and with it ht.access, which holds the access rules.
# Moved here from evolution-cms/salo2 (MIT license).
ARG PHP_VERSION=8.4
FROM php:${PHP_VERSION}-apache
RUN apt-get update && apt-get install -y \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libzip-dev \
        libpq-dev \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd

RUN a2enmod rewrite

RUN docker-php-ext-install mysqli pdo pdo_mysql pdo_pgsql pgsql zip

RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

RUN apt-get install -y \
        git \
        tree \
        vim \
        wget \
        subversion

ADD php.ini /usr/local/etc/php/conf.d/40-custom.ini

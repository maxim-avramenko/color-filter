FROM php:8.3-fpm

ARG TIME_ZONE=Europe/Moscow
ENV TZ=${TIME_ZONE}
ARG TIME_ZONE=Europe/Moscow
ENV TZ=${TIME_ZONE}
ARG USER=www-data
ENV USER=${USER}
ARG USER_ID=1000
ENV USER_ID=${USER_ID}
ARG GROUP=www-data
ENV GROUP=${GROUP}
ARG GROUP_ID=1000
ENV GROUP_ID=${GROUP_ID}


RUN groupadd -r -g ${GROUP_ID} ${GROUP} \
    && useradd --no-log-init -r -g ${USER} -u ${USER_ID} ${USER} \
    && mkdir -p /home/${USER}/.composer \
    && chown -R ${USER}:${GROUP} /home \
    && ln -snf /usr/share/zoneinfo/${TZ} /etc/localtime && echo ${TZ} > /etc/timezone \
    && apt-get update \
    && mkdir -p /usr/share/man/man1 \
    && mkdir -p /usr/share/man/man7 \
    && mkdir -p /usr/share/man/man8 \
    && apt-get install -y --no-install-recommends \
        autoconf \
        curl \
        debhelper \
        default-mysql-client \
        g++ \
        git \
        libc6 \
        libmemcached-dev \
        libcurl4-openssl-dev \
        libssh2-1 \
        libssh2-1-dev \
        libgmp-dev \
        sudo \
        ffmpeg \
        procps \
        acl \
        imagemagick \
        pngquant \
        cmake \
        nasm \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libmcrypt-dev \
        libpng-dev \
        libxml2-dev \
        libicu-dev \
        libzip-dev \
        libpq-dev \
        libwebp-dev \
        libmagickwand-dev \
        nano \
        postgresql-client \
        tzdata \
        zip \
        unzip \
        wget \
        zlib1g-dev \
        libkrb5-dev \
        librabbitmq-dev \
        libssh-dev \
        librdkafka-dev \
        iputils-ping \
    && docker-php-ext-configure pgsql -with-pgsql=/usr/local/pgsql \
    && docker-php-ext-configure pcntl --enable-pcntl \
    && docker-php-ext-configure soap --enable-soap \
    && docker-php-ext-configure gmp \
    && docker-php-ext-configure gd --enable-gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        curl \
        gd \
        gmp \
        iconv \
        intl \
        opcache \
        mysqli \
        pdo \
        pdo_mysql \
        pgsql \
        pdo_pgsql \
        sockets \
        xml \
        bcmath \
        ctype \
        dom \
        filter \
        gettext \
        pcntl \
        session \
        simplexml \
        soap \
        sockets \
        zip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/* /tmp/* /var/tmp/* /usr/share/doc/* \
    && curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer --version=2.7.1 \
    && curl -sS https://get.symfony.com/cli/installer | bash \
    && mv /root/.symfony5/bin/symfony /usr/local/bin/symfony \
    && cd /opt \
    && git clone https://github.com/mozilla/mozjpeg.git \
    && cd ./mozjpeg \
    && cmake -G"Unix Makefiles" \
    && make \
    && make install

# bcmath bz2 calendar ctype curl dba dom enchant exif ffi fileinfo filter ftp gd gettext gmp hash iconv imap intl json ldap mbstring mysqli oci8 odbc opcache pcntl pdo pdo_dblib pdo_firebird pdo_mysql pdo_oci pdo_odbc pdo_pgsql pdo_sqlite pgsql phar posix pspell readline reflection session shmop simplexml snmp soap sockets sodium spl standard sysvmsg sysvsem sysvshm tidy tokenizer xml xmlreader xmlrpc xmlwriter xsl zend_test zip

RUN pecl install xdebug \
    && pecl install amqp \
    && pecl install memcached \
    && pecl install mongodb \
    && pecl install apcu \
    && pecl install ssh2 \
    && pecl install -o -f redis \
    && rm -rf /tmp/pear \
    && docker-php-ext-enable \
        xdebug \
        amqp \
        apcu \
        ssh2 \
        memcached \
        mongodb \
        redis

RUN git clone https://github.com/Imagick/imagick.git --depth 1 /tmp/imagick && \
        cd /tmp/imagick && \
        git fetch origin master && \
        git switch master && \
        cd /tmp/imagick && \
        phpize && \
        ./configure && \
        make && \
        make install && \
        docker-php-ext-enable imagick

COPY conf/opcache.ini ${PHP_INI_DIR}/conf.d/opcache.ini
COPY conf/xdebug.ini ${PHP_INI_DIR}/conf.d/xdebug.ini
COPY conf/php.ini ${PHP_INI_DIR}/php.ini

RUN echo "${USER} ALL=(root) NOPASSWD: ALL" > /etc/sudoers.d/${USER}

USER ${USER}

WORKDIR /catalog

CMD ["php-fpm"]


# docker build --no-cache --build-arg USER=${USER} --build-arg USER_ID=$(id -u) --build-arg GROUP=${USER} --build-arg GROUP_ID=$(id -g) -f 8.3.dev.Dockerfile -t shopotam/php-fpm-8.3-xdebug:dev .


# docker build --no-cache --build-arg USER=${USER} --build-arg USER_ID=$(id -u) --build-arg GROUP=${USER} --build-arg GROUP_ID=$(id -g) -f 8.3.dev.Dockerfile -t shopotam/php-fpm-8.3-xdebug:dev .
# docker build --build-arg USER=${USER} --build-arg USER_ID=$(id -u) --build-arg GROUP=${USER} --build-arg GROUP_ID=$(id -g) -f 8.3.dev.Dockerfile -t shopotam/php-fpm-8.3-xdebug:dev .






# docker build --build-arg USER=${USER} --build-arg GROUP=${USER} -f 8.3.base.dev.Dockerfile -t shopotam/php-fpm-8.3-xdebug-new:dev .
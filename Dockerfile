FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql \
    && php -r "foreach (['pdo_mysql','mbstring','xmlwriter','simplexml'] as \$ext) { if (!extension_loaded(\$ext)) { fwrite(STDERR, \"Missing extension: \$ext\n\"); exit(1); } } if (PHP_INT_SIZE < 8) { fwrite(STDERR, \"64-bit PHP required\n\"); exit(1); }"

RUN { \
        echo 'display_errors=Off'; \
        echo 'log_errors=On'; \
        echo 'expose_php=Off'; \
    } > /usr/local/etc/php/conf.d/orderforge.ini

COPY docker/apache-orderforge.conf /etc/apache2/sites-available/orderforge.conf
RUN a2dissite 000-default && a2ensite orderforge

WORKDIR /var/www/html
COPY app/ /var/www/html/app/
COPY public/ /var/www/html/public/
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod 0755 /usr/local/bin/entrypoint.sh

ENV PORT=10000
EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

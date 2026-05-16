FROM php:8.2-apache

RUN docker-php-ext-install mysqli \
    && docker-php-ext-enable mysqli \
    && a2enmod rewrite headers

WORKDIR /var/www/html

COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

COPY . /var/www/html

RUN chown -R www-data:www-data /var/www/html/uploads

# Cloud platforms assign PORT at runtime; entrypoint rewrites Apache Listen.
EXPOSE 80

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]

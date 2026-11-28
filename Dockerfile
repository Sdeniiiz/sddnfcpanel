FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers expires

WORKDIR /var/www/html
COPY . /var/www/html/

# Ensure upload directory exists and set permissions
RUN mkdir -p /var/www/html/uploads/business/logos \
             /var/www/html/uploads/business/covers \
             /var/www/html/uploads/business/campaigns \
    && chown -R www-data:www-data /var/www/html/uploads \
    && find /var/www/html -type d -exec chmod 755 {} \; \
    && find /var/www/html -type f -exec chmod 644 {} \;

EXPOSE 80

CMD ["apache2-foreground"]

FROM php:8.2-apache

# Enable Apache rewrite & ensure writable SQLite data directory
RUN a2enmod rewrite \
    && mkdir -p /var/www/html/data \
    && chown -R www-data:www-data /var/www/html

COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html/data /var/www/html/assets/img \
    && chmod -R 775 /var/www/html/data /var/www/html/assets/img

# Render/Railway inject PORT env var; default to 80 locally
CMD ["/bin/sh", "-c", "sed -i \"s/80/${PORT:-80}/g\" /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf && apache2-foreground"]

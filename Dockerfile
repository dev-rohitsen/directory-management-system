FROM php:8.2-apache

# Suppress Apache ServerName warning and enable mod_rewrite
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf \
    && a2enmod rewrite

# Use production php.ini defaults
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Copy application web root into Apache document root
COPY ["Directory Management System/Directory Management System/dms/", "/var/www/html/"]

RUN chown -R www-data:www-data /var/www/html

EXPOSE 10000

# Bind Apache dynamically to Render's $PORT (defaults to 80 locally)
CMD ["/bin/sh", "-c", "PORT=${PORT:-80}; sed -i -E \"s/^Listen [0-9]+/Listen ${PORT}/\" /etc/apache2/ports.conf && sed -i -E \"s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${PORT}>/\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]

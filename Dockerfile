FROM php:8.2-apache

# Install PDO MySQL extension, CA certificates (for TLS MySQL like TiDB / Aiven), and enable rewrite/headers
RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates \
    && docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Set production-safe PHP defaults
RUN { \
        echo 'display_errors=Off'; \
        echo 'log_errors=On'; \
        echo 'error_reporting=E_ALL & ~E_DEPRECATED & ~E_STRICT'; \
        echo 'expose_php=Off'; \
        echo 'upload_max_filesize=10M'; \
        echo 'post_max_size=12M'; \
        echo 'memory_limit=256M'; \
    } > /usr/local/etc/php/conf.d/webank.ini

# Configure Apache DirectoryIndex & AllowOverride
RUN { \
        echo 'DirectoryIndex index.html index.php'; \
        echo '<Directory /var/www/html>'; \
        echo '    Options -Indexes +FollowSymLinks'; \
        echo '    AllowOverride All'; \
        echo '    Require all granted'; \
        echo '</Directory>'; \
    } > /etc/apache2/conf-available/webank.conf \
    && a2enconf webank

# Copy application files
WORKDIR /var/www/html
COPY . /var/www/html

# Ensure writable session directory and clean entrypoint permissions
RUN mkdir -p /var/www/html/sessions \
    && chown -R www-data:www-data /var/www/html/sessions \
    && chmod 775 /var/www/html/sessions \
    && chmod +x /var/www/html/docker-entrypoint.sh

# Render injects PORT dynamically at runtime
ENV PORT=10000
EXPOSE 10000

ENTRYPOINT ["/var/www/html/docker-entrypoint.sh"]

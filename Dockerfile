FROM php:8.2-apache

# Install PDO MySQL extension, CA certificates (for external TLS MySQL), and MariaDB (for all-in-one backend deploys)
RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates mariadb-server mariadb-client \
    && docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Low-memory MariaDB tuning for Render Free (512 MB RAM)
RUN { \
        echo '[mysqld]'; \
        echo 'bind-address = 127.0.0.1'; \
        echo 'port = 3306'; \
        echo 'innodb_buffer_pool_size = 32M'; \
        echo 'innodb_log_file_size = 16M'; \
        echo 'max_connections = 40'; \
        echo 'performance_schema = OFF'; \
        echo 'skip_name_resolve = ON'; \
        echo 'character-set-server = utf8mb4'; \
        echo 'collation-server = utf8mb4_unicode_ci'; \
    } > /etc/mysql/mariadb.conf.d/99-webank.cnf \
    && mkdir -p /run/mysqld \
    && chown -R mysql:mysql /run/mysqld /var/lib/mysql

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

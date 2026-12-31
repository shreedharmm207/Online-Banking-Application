#!/bin/sh
set -e

PORT="${PORT:-10000}"
DB_HOST_VAL="${DB_HOST:-127.0.0.1}"
DB_PORT_VAL="${DB_PORT:-3306}"
DB_NAME_VAL="${DB_NAME:-sdbank}"
DB_USER_VAL="${DB_USER:-root}"

# Configure Apache to listen on the dynamic PORT provided by Render
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure sessions directory exists and is writable by www-data
mkdir -p /var/www/html/sessions
chown -R www-data:www-data /var/www/html/sessions
chmod 775 /var/www/html/sessions

# Start bundled MariaDB when no external DB_HOST is configured
if [ "${DB_HOST_VAL}" = "127.0.0.1" ] || [ "${DB_HOST_VAL}" = "localhost" ]; then
    echo "[WEBANK] Starting bundled MariaDB backend on 127.0.0.1:${DB_PORT_VAL}..."
    mkdir -p /run/mysqld
    chown -R mysql:mysql /run/mysqld /var/lib/mysql

    if [ ! -d /var/lib/mysql/mysql ]; then
        mariadb-install-db --user=mysql --datadir=/var/lib/mysql >/dev/null
    fi

    mariadbd --user=mysql --datadir=/var/lib/mysql --pid-file=/run/mysqld/mysqld.pid &

    # Wait up to 30s for MariaDB to become ready
    i=0
    until mariadb-admin ping --silent >/dev/null 2>&1; do
        i=$((i + 1))
        if [ "$i" -ge 30 ]; then
            echo "[WEBANK] MariaDB failed to start within 30s"
            exit 1
        fi
        sleep 1
    done

    # Configure database and TCP root access for PHP PDO
    mariadb -u root <<EOSQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME_VAL}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER USER 'root'@'localhost' IDENTIFIED VIA mysql_native_password USING '';
CREATE USER IF NOT EXISTS 'root'@'127.0.0.1' IDENTIFIED VIA mysql_native_password USING '';
GRANT ALL PRIVILEGES ON *.* TO 'root'@'127.0.0.1' WITH GRANT OPTION;
FLUSH PRIVILEGES;
EOSQL

    # Import database.sql automatically on first boot
    TABLE_EXISTS="$(mariadb -u root -N -s -e "SHOW TABLES FROM \`${DB_NAME_VAL}\` LIKE 'users';" || true)"
    if [ -z "${TABLE_EXISTS}" ]; then
        echo "[WEBANK] Importing initial database schema and seed data..."
        mariadb -u root "${DB_NAME_VAL}" < /var/www/html/database.sql
    fi

    # Run self-healing schema upgrade to provision UPI IDs, Debit Cards, FD, Loan & Support Ticket
    echo "[WEBANK] Running PHP backend schema check..."
    DB_HOST=127.0.0.1 DB_PORT="${DB_PORT_VAL}" DB_NAME="${DB_NAME_VAL}" DB_USER="${DB_USER_VAL}" DB_PASS="${DB_PASS:-}" \
        php -r "require '/var/www/html/config/database.php'; Database::getConnection();" || true

    echo "[WEBANK] Bundled database ready."
else
    echo "[WEBANK] Using external MySQL backend at ${DB_HOST_VAL}:${DB_PORT_VAL}"
fi

exec apache2-foreground

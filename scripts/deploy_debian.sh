#!/usr/bin/env bash
set -euo pipefail

# Deploys the Music School project on a Debian-based server running Apache.
# Customize the variables below or override them via environment variables
# before executing this script. Example:
#   sudo APP_DOMAIN=music-school.example.com DB_PASS='superSecret' ./deploy_debian.sh

APP_NAME=${APP_NAME:-projet-web-epita-s7}
APP_DIR=${APP_DIR:-/var/www/${APP_NAME}}
GIT_REPO=${GIT_REPO:-https://github.com/DemoxDev/projet-web-epita-s7.git}
APP_DOMAIN=${APP_DOMAIN:-music-school.local}
APACHE_CONF=/etc/apache2/sites-available/${APP_NAME}.conf
DB_NAME=${DB_NAME:-projet_web_3}
DB_USER=${DB_USER:-root}
DB_PASS=${DB_PASS:-CHANGE_ME}
IMPORT_SCHEMA=${IMPORT_SCHEMA:-false}

REQUIRED_PACKAGES=(apache2 mariadb-client mariadb-server php php-cli php-mysql php-xml php-mbstring unzip curl git)

require_root() {
    if [[ ${EUID} -ne 0 ]]; then
        echo "[Error] Please run this script with sudo or as root." >&2
        exit 1
    fi
}

install_packages() {
    echo "[Info] Updating apt cache and installing packages..."
    apt-get update -y
    apt-get install -y "${REQUIRED_PACKAGES[@]}"
}

install_composer() {
    if command -v composer >/dev/null 2>&1; then
        echo "[Info] Composer already installed."
        return
    fi

    echo "[Info] Installing Composer globally..."
    curl -sS https://getcomposer.org/installer -o /tmp/composer-setup.php
    php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
    rm -f /tmp/composer-setup.php
}

sync_source() {
    if [[ -d ${APP_DIR}/.git ]]; then
        echo "[Info] Existing repository detected. Pulling latest changes..."
        git -C "${APP_DIR}" fetch --all
        git -C "${APP_DIR}" reset --hard origin/main
    else
        echo "[Info] Cloning repository ${GIT_REPO} into ${APP_DIR}..."
        git clone "${GIT_REPO}" "${APP_DIR}"
    fi
}

run_composer() {
    echo "[Info] Installing PHP dependencies..."
    cd "${APP_DIR}"
    sudo -u www-data composer install --no-dev --optimize-autoloader --no-interaction
}

configure_permissions() {
    echo "[Info] Setting file permissions..."
    chown -R www-data:www-data "${APP_DIR}"
    find "${APP_DIR}" -type f -exec chmod 640 {} \;
    find "${APP_DIR}" -type d -exec chmod 750 {} \;
}

configure_apache() {
    echo "[Info] Creating Apache virtual host at ${APACHE_CONF}..."
    cat <<EOF > "${APACHE_CONF}"
<VirtualHost *:80>
    ServerName ${APP_DOMAIN}
    ServerAdmin webmaster@${APP_DOMAIN}
    DocumentRoot ${APP_DIR}/public

    <Directory ${APP_DIR}/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog \\\${APACHE_LOG_DIR}/${APP_NAME}-error.log
    CustomLog \\\${APACHE_LOG_DIR}/${APP_NAME}-access.log combined
</VirtualHost>
EOF

    a2enmod rewrite
    a2ensite "${APP_NAME}"
    systemctl reload apache2
}

import_schema_if_requested() {
    if [[ ${IMPORT_SCHEMA} != "true" ]]; then
        echo "[Info] IMPORT_SCHEMA=false, skipping database import."
        return
    fi

    SCHEMA_FILE=${APP_DIR}/database/schema.sql
    if [[ ! -f ${SCHEMA_FILE} ]]; then
        echo "[Warn] ${SCHEMA_FILE} not found. Skipping import."
        return
    fi

    echo "[Info] Importing database schema into ${DB_NAME}..."
    mysql -u "${DB_USER}" "${DB_NAME}" -p"${DB_PASS}" < "${SCHEMA_FILE}"
}

main() {
    require_root
    install_packages
    install_composer
    sync_source
    run_composer
    configure_permissions
    configure_apache
    import_schema_if_requested

    cat <<EONOTE
[Success] Deployment completed.
- Project directory: ${APP_DIR}
- Apache site: ${APP_NAME} (${APP_DOMAIN})
- Remember to edit config/db.php with the correct DB credentials if needed.
- Set IMPORT_SCHEMA=true to load database/schema.sql automatically.
EONOTE
}

main "$@"

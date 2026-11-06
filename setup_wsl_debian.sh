#!/usr/bin/env bash
# ==============================================================================
# SIA - Educación Continua | Setup Local WSL (Debian 13 Trixie / Debian 12)
# Stack: Apache 2.4 + PHP 8.4 (FPM) + PostgreSQL 17.x + Composer + Node.js
# ==============================================================================

set -euo pipefail
export DEBIAN_FRONTEND=noninteractive

echo ">>> [1/5] Actualizando repositorios base de Debian..."
apt-get update -y
apt-get install -y --no-install-recommends \
    lsb-release \
    ca-certificates \
    apt-transport-https \
    curl \
    gnupg \
    unzip \
    git

echo ">>> [2/5] Instalando Apache 2.4, PHP 8.4 y extensiones para Laravel 11..."
apt-get install -y \
    apache2 \
    php8.4 \
    php8.4-fpm \
    php8.4-cli \
    php8.4-common \
    php8.4-pgsql \
    php8.4-mbstring \
    php8.4-xml \
    php8.4-curl \
    php8.4-zip \
    php8.4-bcmath \
    php8.4-intl \
    php8.4-gd \
    php8.4-soap \
    php8.4-opcache

echo ">>> Configurando Apache para procesar PHP 8.4 vía PHP-FPM..."
a2enmod proxy_fcgi setenvif rewrite headers || true
a2enconf php8.4-fpm || true

echo ">>> [3/5] Instalando PostgreSQL 17..."
apt-get install -y postgresql-17 postgresql-client-17

echo ">>> [4/5] Instalando Composer..."
if ! command -v composer &> /dev/null; then
    curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi

echo ">>> [5/5] Iniciando servicios de Apache, PHP-FPM y PostgreSQL..."
service apache2 restart || true
service php8.4-fpm restart || true
service postgresql restart || true

echo ">>> Configurando usuario y base de datos inicial para SIA..."
su - postgres -c "psql -c \"DO \\\$\\\$
BEGIN
    IF NOT EXISTS (SELECT FROM pg_catalog.pg_roles WHERE rolname = 'sia_user') THEN
        CREATE ROLE sia_user WITH LOGIN PASSWORD 'sia_secret_password' SUPERUSER;
    END IF;
END
\\\$\\\$;\""

su - postgres -c "psql -c \"SELECT 1 FROM pg_database WHERE datname = 'sia_educacion_continua'\"" | grep -q 1 || \
su - postgres -c "psql -c \"CREATE DATABASE sia_educacion_continua OWNER sia_user;\""

echo "=============================================================================="
echo " INSTALACIÓN COMPLETADA EXITOSAMENTE EN DEBIAN 13"
echo " - PHP: $(php -v | head -n 1)"
echo " - Composer: $(composer --version | head -n 1)"
echo " - PostgreSQL: $(psql --version)"
echo " - Apache: $(apache2 -v | head -n 1)"
echo " Base de datos: sia_educacion_continua | Usuario: sia_user"
echo "=============================================================================="

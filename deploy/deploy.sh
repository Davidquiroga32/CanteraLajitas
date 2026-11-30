#!/usr/bin/env bash
#
# Publica en el servidor la última versión de la rama main de GitHub.
# Se corre con el usuario "deploy":   bash /var/www/cantera-lajitas/deploy/deploy.sh
#
# Mientras trabaja, el sitio muestra "Estamos actualizando el sistema" (unos segundos).
# Si algo falla, el sitio queda en mantenimiento y el error se ve en pantalla;
# así nadie trabaja sobre una versión a medio instalar.
#
set -euo pipefail

APP_DIR="/var/www/cantera-lajitas"
APP_USUARIO="cantera"
PHP="8.5"

como_app() { sudo -u "$APP_USUARIO" "$@"; }
paso() { printf '\n\033[1;34m==> %s\033[0m\n' "$1"; }

trap 'printf "\n\033[1;31mFalló el despliegue. El sitio sigue en mantenimiento.\033[0m\nRevisa el error de arriba; para volver a abrirlo sin cambios: sudo -u %s php %s/artisan up\n" "$APP_USUARIO" "$APP_DIR"' ERR

cd "$APP_DIR"

paso "Modo mantenimiento"
como_app php artisan down --render="errors::503" --retry=15 || true

paso "Código nuevo desde GitHub (main)"
como_app git pull --ff-only --quiet origin main
como_app git log -1 --format='Versión: %h %s'

paso "Dependencias"
como_app composer install --no-dev --optimize-autoloader --no-interaction --quiet
como_app npm ci --no-audit --no-fund --silent
como_app npm run build --silent

paso "Base de datos"
como_app php artisan migrate --force

paso "Cachés"
como_app php artisan optimize:clear >/dev/null
como_app php artisan optimize

paso "PHP-FPM (carga el código nuevo)"
sudo systemctl reload "php${PHP}-fpm"

paso "Sitio abierto de nuevo"
como_app php artisan up

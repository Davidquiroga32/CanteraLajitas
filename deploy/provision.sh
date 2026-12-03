#!/usr/bin/env bash
#
# Prepara un VPS Ubuntu (24.04 o más nuevo) para Cantera Lajitas. Se corre UNA vez,
# como root:  bash provision.sh
#
# Instala Nginx, PHP 8.5-FPM, MySQL, Composer, Node 22, Git, firewall, fail2ban y
# actualizaciones automáticas de seguridad; crea el usuario administrador "deploy"
# (entra con la misma llave SSH de root) y el usuario "cantera", dueño del sitio;
# crea la base de datos con una clave aleatoria, descarga el código e instala la app.
#
# No toca el acceso SSH ni el certificado HTTPS: esos pasos van aparte, cuando se
# compruebe que "deploy" puede entrar (asegurar-ssh.sh) y con el dominio listo (certbot).
#
set -euo pipefail

DOMINIO="cantera-lajitas.com"
REPO="https://github.com/Davidquiroga32/CanteraLajitas.git"
APP_USUARIO="cantera"
APP_DIR="/var/www/cantera-lajitas"
DB_NOMBRE="cantera_lajitas"
DB_USUARIO="cantera"
PHP="8.5"

paso() { printf '\n\033[1;34m==> %s\033[0m\n' "$1"; }

if [[ $EUID -ne 0 ]]; then
    echo "Corre este script como root." >&2
    exit 1
fi

export DEBIAN_FRONTEND=noninteractive

paso "Sistema al día y zona horaria de Colombia"
apt-get update -q
apt-get -y -q upgrade
timedatectl set-timezone America/Bogota
apt-get -y -q install ca-certificates curl gnupg git unzip software-properties-common \
    ufw fail2ban python3-systemd unattended-upgrades rclone

paso "Actualizaciones de seguridad automáticas"
dpkg-reconfigure -f noninteractive unattended-upgrades

paso "PHP ${PHP} (repositorio de Ondřej Surý)"
add-apt-repository -y ppa:ondrej/php
apt-get update -q
apt-get -y -q install "php${PHP}-fpm" "php${PHP}-cli" "php${PHP}-mysql" "php${PHP}-mbstring" \
    "php${PHP}-xml" "php${PHP}-zip" "php${PHP}-gd" "php${PHP}-curl" "php${PHP}-intl" "php${PHP}-bcmath"

paso "Nginx y MySQL"
apt-get -y -q install nginx mysql-server
systemctl enable --now nginx mysql "php${PHP}-fpm"

paso "Node 22 (repositorio oficial de NodeSource) para compilar los estilos"
install -d -m 0755 /etc/apt/keyrings
curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key \
    | gpg --dearmor --yes -o /etc/apt/keyrings/nodesource.gpg
echo "deb [signed-by=/etc/apt/keyrings/nodesource.gpg] https://deb.nodesource.com/node_22.x nodistro main" \
    > /etc/apt/sources.list.d/nodesource.list
apt-get update -q
apt-get -y -q install nodejs

paso "Composer (instalador oficial, con verificación de firma)"
if ! command -v composer >/dev/null; then
    ESPERADA="$(curl -fsSL https://composer.github.io/installer.sig)"
    curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
    ACTUAL="$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")"
    if [[ "$ESPERADA" != "$ACTUAL" ]]; then
        echo "La firma del instalador de Composer no coincide. Se detiene." >&2
        exit 1
    fi
    php /tmp/composer-setup.php --quiet --install-dir=/usr/local/bin --filename=composer
    rm /tmp/composer-setup.php
fi

paso "SSH también por el puerto 2222 (algunas redes bloquean el 22)"
printf 'Port 22
Port 2222
' > /etc/ssh/sshd_config.d/01-puertos.conf
systemctl daemon-reload
systemctl restart ssh.socket 2>/dev/null || true
systemctl restart ssh

paso "Firewall: solo SSH (22 y 2222), HTTP y HTTPS"
ufw allow OpenSSH
ufw allow 2222/tcp
ufw allow 'Nginx Full'
ufw --force enable

paso "fail2ban: bloquea a quien intente adivinar el acceso por SSH"
cat > /etc/fail2ban/jail.d/cantera.local <<'EOF'
[sshd]
enabled = true
backend = systemd
maxretry = 5
findtime = 10m
bantime = 1h
EOF
systemctl enable --now fail2ban
systemctl restart fail2ban

paso "Usuario administrador 'deploy' (entra con la llave SSH de root)"
if ! id deploy >/dev/null 2>&1; then
    adduser --disabled-password --gecos "" deploy
    usermod -aG sudo deploy
fi
install -d -m 0700 -o deploy -g deploy /home/deploy/.ssh
sort -u /root/.ssh/authorized_keys > /home/deploy/.ssh/authorized_keys
chown deploy:deploy /home/deploy/.ssh/authorized_keys
chmod 0600 /home/deploy/.ssh/authorized_keys
# deploy usa sudo sin contraseña (no tiene contraseña: solo entra con la llave).
echo "deploy ALL=(ALL) NOPASSWD:ALL" > /etc/sudoers.d/90-deploy
chmod 0440 /etc/sudoers.d/90-deploy

paso "Usuario del sitio '${APP_USUARIO}'"
if ! id "$APP_USUARIO" >/dev/null 2>&1; then
    adduser --system --group --home "/home/${APP_USUARIO}" --shell /bin/bash "$APP_USUARIO"
fi
install -d -m 0755 /var/www
install -d -o "$APP_USUARIO" -g "$APP_USUARIO" -m 0755 "$APP_DIR"

paso "Base de datos con clave aleatoria"
DB_CLAVE_ARCHIVO="/root/.cantera-db"
if [[ ! -f "$DB_CLAVE_ARCHIVO" ]]; then
    openssl rand -base64 30 | tr -dc 'A-Za-z0-9' | head -c 32 > "$DB_CLAVE_ARCHIVO"
    chmod 0600 "$DB_CLAVE_ARCHIVO"
fi
DB_CLAVE="$(cat "$DB_CLAVE_ARCHIVO")"
mysql <<SQL
CREATE DATABASE IF NOT EXISTS ${DB_NOMBRE} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USUARIO}'@'localhost' IDENTIFIED BY '${DB_CLAVE}';
ALTER USER '${DB_USUARIO}'@'localhost' IDENTIFIED BY '${DB_CLAVE}';
GRANT ALL PRIVILEGES ON ${DB_NOMBRE}.* TO '${DB_USUARIO}'@'localhost';
FLUSH PRIVILEGES;
SQL

paso "Código de la aplicación"
if [[ ! -d "$APP_DIR/.git" ]]; then
    sudo -u "$APP_USUARIO" git clone --quiet "$REPO" "$APP_DIR"
fi

if [[ ! -f "$APP_DIR/.env" ]]; then
    sudo -u "$APP_USUARIO" cp "$APP_DIR/.env.production.example" "$APP_DIR/.env"
    sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=${DB_CLAVE}|" "$APP_DIR/.env"
    chmod 0640 "$APP_DIR/.env"
fi

cd "$APP_DIR"
sudo -u "$APP_USUARIO" composer install --no-dev --optimize-autoloader --no-interaction --quiet
if ! grep -q '^APP_KEY=base64' .env; then
    sudo -u "$APP_USUARIO" php artisan key:generate --force
fi
sudo -u "$APP_USUARIO" npm ci --no-audit --no-fund --silent
sudo -u "$APP_USUARIO" npm run build --silent
sudo -u "$APP_USUARIO" php artisan migrate --force
sudo -u "$APP_USUARIO" php artisan db:seed --force
sudo -u "$APP_USUARIO" php artisan storage:link || true
sudo -u "$APP_USUARIO" php artisan optimize

paso "MySQL: escrituras más rápidas en el disco del VPS"
cp "$APP_DIR/deploy/mysql/zz-cantera-rendimiento.cnf" /etc/mysql/mysql.conf.d/zz-cantera-rendimiento.cnf
systemctl restart mysql

paso "PHP-FPM propio del sitio"
cp "$APP_DIR/deploy/php/cantera.conf" "/etc/php/${PHP}/fpm/pool.d/cantera.conf"
systemctl reload "php${PHP}-fpm"

paso "Nginx"
cp "$APP_DIR/deploy/nginx/cantera-lajitas.conf" /etc/nginx/sites-available/cantera-lajitas.conf
ln -sf /etc/nginx/sites-available/cantera-lajitas.conf /etc/nginx/sites-enabled/cantera-lajitas.conf
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl reload nginx

paso "Programador de tareas de Laravel (cada minuto)"
echo "* * * * * ${APP_USUARIO} cd ${APP_DIR} && php artisan schedule:run >> /dev/null 2>&1" > /etc/cron.d/cantera-laravel

paso "Listo"
echo "Sitio instalado en ${APP_DIR}. Siguiente: comprobar que 'deploy' entra por SSH,"
echo "luego asegurar-ssh.sh y el certificado HTTPS para ${DOMINIO}. Después de certbot, activar HTTP/2:"
echo "  sed -i -e 's/listen \[::\]:443 ssl ipv6only=on;/listen [::]:443 ssl http2 ipv6only=on;/' -e 's/listen 443 ssl;/listen 443 ssl http2;/' /etc/nginx/sites-available/cantera-lajitas.conf && nginx -t && systemctl reload nginx"

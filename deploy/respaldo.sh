#!/usr/bin/env bash
#
# Copia de seguridad diaria de la base de datos. La corre root desde cron
# (/etc/cron.d/cantera-respaldo, todos los días a las 2:30 a. m.).
#
# 1. Saca una copia comprimida de toda la base de datos.
# 2. Guarda las de los últimos 14 días en el servidor (/var/backups/cantera).
# 3. Si rclone tiene configurado el destino "b2", sube la copia a Backblaze.
#
# Para restaurar una copia:  gunzip -c ARCHIVO.sql.gz | mysql cantera_lajitas
#
set -euo pipefail

DB_NOMBRE="cantera_lajitas"
CARPETA="/var/backups/cantera"
DIAS_EN_SERVIDOR=14
DESTINO_B2="b2:cantera-lajitas-respaldos/base-de-datos"
REGISTRO="/var/log/cantera-respaldo.log"

install -d -m 0700 "$CARPETA"
ARCHIVO="${CARPETA}/cantera-$(date +%Y%m%d-%H%M).sql.gz"

{
    echo "[$(date '+%F %T')] Inicio"

    mysqldump --single-transaction --quick --routines --no-tablespaces "$DB_NOMBRE" | gzip -9 > "$ARCHIVO"
    chmod 0600 "$ARCHIVO"
    echo "Copia local: $ARCHIVO ($(du -h "$ARCHIVO" | cut -f1))"

    find "$CARPETA" -name 'cantera-*.sql.gz' -mtime +"$DIAS_EN_SERVIDOR" -delete

    if rclone listremotes 2>/dev/null | grep -q '^b2:$'; then
        rclone copy "$ARCHIVO" "$DESTINO_B2" --quiet
        echo "Subida a Backblaze: listo"
    else
        echo "AVISO: rclone no tiene configurado Backblaze (b2); la copia solo quedó en el servidor."
    fi

    echo "[$(date '+%F %T')] Fin"
} >> "$REGISTRO" 2>&1

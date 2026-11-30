#!/usr/bin/env bash
#
# Guarda en el servidor la llave de Backblaze para las copias de seguridad y prueba
# que sirve. Correr como root (lo hace el dueño de la cuenta, no se comparte la llave):
#   sudo bash /var/www/cantera-lajitas/deploy/configurar-b2.sh
#
# La llave no se ve mientras se escribe ni queda en el historial de comandos.
#
set -euo pipefail

BUCKET="cantera-lajitas-respaldos"

read -r -p "keyID de Backblaze: " ID
read -r -s -p "applicationKey de Backblaze (no se verá al pegarla): " CLAVE
echo

if [[ -z "$ID" || -z "$CLAVE" ]]; then
    echo "Falta el keyID o la applicationKey. No se guardó nada." >&2
    exit 1
fi

# hard_delete=false: rclone nunca borra copias en Backblaze, solo sube.
rclone config create b2 b2 account="$ID" key="$CLAVE" hard_delete=false --non-interactive >/dev/null
chmod 0600 /root/.config/rclone/rclone.conf

PRUEBA="/tmp/prueba-cantera-$(date +%s).txt"
echo "Prueba de conexión desde el servidor de Cantera Lajitas ($(date '+%F %T'))" > "$PRUEBA"

if rclone copy "$PRUEBA" "b2:${BUCKET}/pruebas" --quiet; then
    echo "Llave guardada y probada: se pudo subir un archivo de prueba a ${BUCKET}/pruebas."
else
    echo "La llave se guardó, pero la prueba de subida falló. Revisa que la llave tenga acceso a ${BUCKET}." >&2
    exit 1
fi
rm -f "$PRUEBA"

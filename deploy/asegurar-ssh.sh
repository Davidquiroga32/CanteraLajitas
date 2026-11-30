#!/usr/bin/env bash
#
# Cierra el acceso SSH: nadie entra como root ni con contraseña, solo el usuario
# "deploy" con su llave. Correr como root SOLO después de comprobar que
# "ssh deploy@IP" funciona (si no, se podría perder el acceso; quedaría la consola de Contabo).
#
set -euo pipefail

if [[ ! -s /home/deploy/.ssh/authorized_keys ]]; then
    echo "deploy no tiene llave SSH. No se cambia nada." >&2
    exit 1
fi

# El nombre empieza por 00 para que gane sobre otros archivos (p. ej. 50-cloud-init.conf).
cat > /etc/ssh/sshd_config.d/00-cantera.conf <<'EOF'
PermitRootLogin no
PasswordAuthentication no
KbdInteractiveAuthentication no
PubkeyAuthentication yes
AllowUsers deploy
MaxAuthTries 3
EOF

sshd -t
systemctl reload ssh
echo "SSH asegurado: solo 'deploy' con llave."

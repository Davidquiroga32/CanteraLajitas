# Cantera Lajitas en el servidor

Sitio: **https://cantera-lajitas.com** · VPS de Contabo `89.117.146.141` (Ubuntu 24.04) · dominio en Hostinger.

## Entrar al servidor

Desde PowerShell, con la llave `cantera_vps` (guarda una copia de `.ssh\cantera_vps` en un lugar seguro):

```powershell
ssh -p 2222 -i $env:USERPROFILE\.ssh\cantera_vps deploy@89.117.146.141
```

- Solo entra el usuario `deploy` y solo con la llave (root y contraseñas están desactivados).
- Puerto **2222** porque algunas redes bloquean el 22. El 22 también funciona.
- Si se pierde la llave: consola VNC del panel de Contabo.

## Publicar una actualización

1. En el PC: hacer los cambios, correr las pruebas (`php artisan test --compact`), commit y push a `main`.
2. Esperar que GitHub Actions ("Pruebas") termine en verde (SQLite y MySQL).
3. Publicar:

```powershell
ssh -p 2222 -i $env:USERPROFILE\.ssh\cantera_vps deploy@89.117.146.141 "bash /var/www/cantera-lajitas/deploy/deploy.sh"
```

`deploy.sh` pone el sitio en mantenimiento ("Estamos actualizando el sistema"), descarga `main`,
instala dependencias, compila estilos, aplica migraciones, refresca cachés y vuelve a abrir el sitio.
Si algo falla, el sitio queda en mantenimiento y el error se ve en pantalla. Para abrirlo sin cambios:

```bash
sudo -u cantera php /var/www/cantera-lajitas/artisan up
```

## Copias de seguridad

- Todos los días a las **2:30 a. m.** (`/etc/cron.d/cantera-respaldo` → `/usr/local/sbin/cantera-respaldo`).
- 14 días en el servidor (`/var/backups/cantera`) y en Backblaze (`cantera-lajitas-respaldos/base-de-datos`),
  donde cada copia queda bloqueada 30 días (Object Lock).
- Registro: `sudo tail /var/log/cantera-respaldo.log`.
- Si cambia la llave de Backblaze: `sudo bash /var/www/cantera-lajitas/deploy/configurar-b2.sh`.
- Si `deploy/respaldo.sh` cambia, reinstalarlo:
  `sudo install -o root -g root -m 0700 /var/www/cantera-lajitas/deploy/respaldo.sh /usr/local/sbin/cantera-respaldo`.

Restaurar (reemplaza la base actual; primero sacar una copia de la actual):

```bash
sudo /usr/local/sbin/cantera-respaldo
gunzip -c /var/backups/cantera/ARCHIVO.sql.gz | sudo mysql cantera_lajitas
```

## Vigilancia

- UptimeRobot revisa `https://cantera-lajitas.com/up` cada 5 minutos y avisa por correo si falla.
  `/up` falla si el sitio no responde, si la base de datos no contesta o si queda menos del 10 % de disco.
- Certificado HTTPS: Let's Encrypt, se renueva solo (`certbot.timer`).
- Errores de la aplicación: `sudo tail -50 /var/www/cantera-lajitas/storage/logs/laravel-$(date +%F).log`.

## Usuarios

- Primer administrador (ya creado): `sudo -u cantera php /var/www/cantera-lajitas/artisan cantera:administrador "Nombre" CEDULA correo`.
- Los demás usuarios se crean desde **Equipo** en la aplicación.

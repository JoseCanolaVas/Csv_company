# Alianza CSV

Despliegue independiente de Chocolatinazo. El sitio anteriormente llamado NovaCell
se publica como Alianza CSV, con inicio y catálogo públicos. Los clientes, ventas,
costos, préstamos, usuarios y permisos permanecen detrás de autenticación.

- Dominio: alianzacsv.com y www.alianzacsv.com
- Servidor: 79.143.94.217
- Código: main
- Directorio: /opt/alianzacsv
- Compose: docker/compose/docker-compose.alianza.yml
- Nginx: docker/nginx/alianza.conf (Certbot administra HTTPS en el servidor)
- Datos persistentes: volúmenes alianzacsv_postgres_data y alianzacsv_backend_storage;
  archivos públicos en /opt/alianzacsv/uploads.

Los archivos env/alianza-database.env y env/alianza-backend.env se crean únicamente
en el servidor (permisos 600). Usan contraseñas independientes y una APP_KEY propia.
BOOTSTRAP_ADMIN_EMAIL y BOOTSTRAP_ADMIN_PASSWORD inicializan una sola cuenta nueva;
la semilla no cambia contraseñas existentes. No ejecutar UsuarioSeeder ni importar
la base de datos de Chocolatinazo.

El frontend se genera con BUSINESS_NAME="Alianza CSV" y API_URL=/api. Otros negocios
pueden configurar BUSINESS_NAME en su compilación y en el entorno PHP. No cambiar
la configuración o el mantenimiento del servidor de Chocolatinazo.

Las actualizaciones no deben ejecutar migrate:fresh ni eliminar los volúmenes.
Ejecutar Artisan con --user www-data para respetar permisos de logs y caché.
Usar migrate --force y respaldar primero la base de datos y uploads. Renovación SSL:
systemctl status certbot.timer y certbot renew --dry-run.

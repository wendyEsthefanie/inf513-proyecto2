# Código del sistema web ICAP para Windows

Esta entrega contiene el código fuente comentado de los ocho casos de uso.
Para explicar el código basta con descomprimir la carpeta y abrirla en VS Code.
No incluye credenciales, sesiones, registros, historial Git ni archivos de trabajo.
Las dependencias vendor y node_modules se reconstruyen con sus archivos lock.

## Ejecutar en Windows

Requisitos: PHP 8.3 o superior compatible con composer.lock, Composer 2 y Node.js
22.12 o superior con npm. PHP debe tener habilitadas las extensiones de Laravel,
pdo_pgsql y las de generación SVG del QR, incluida xmlwriter. Composer comprueba
los requisitos de las dependencias instaladas.

1. Descomprime en una carpeta como C:\Proyectos\inf513-proyecto2.
2. Abre PowerShell en esa carpeta.
3. Ejecuta composer install.
4. Ejecuta Copy-Item .env.example .env.
5. Edita .env: completa DB_DATABASE, DB_USERNAME y DB_PASSWORD con los datos
   autorizados de la base PostgreSQL. DB_HOST apunta a Tecnoweb; puedes cambiarlo
   si trabajas con otra base. No se distribuye una contraseña en este paquete.
6. Ejecuta php artisan key:generate.
7. Ejecuta npm ci y después npm run build.
8. Ejecuta .\iniciar-windows.bat o php artisan serve --host=127.0.0.1 --port=8092.
9. Abre http://localhost:8092. Usa una cuenta existente de la base configurada.

No ejecutes migrate:fresh ni seeders sobre la base compartida para esta revisión.
La aplicación se conecta a la base que configures; guardar desde la interfaz
modifica esa base. Para consultar el código no necesitas conectar ninguna base.
El servidor local se detiene con Ctrl+C y no arranca automáticamente con Windows.
La compatibilidad se preparó en el código; no se ejecutó en una máquina Windows.

## Ubicación de los casos de uso

- CU1 Usuarios y acceso: app/Academia/Seguridad.php y
  app/Http/Controllers/AcademiaController.php.
- CU2 Captación y convenios: config/catalogo.json y reglas de oportunidades
  en app/Academia/Gestion.php.
- CU3 Formación y matrícula: config/catalogo.json y acción matricular
  en app/Academia/Gestion.php.
- CU4 Trámites institucionales: reglas de trámites en app/Academia/Gestion.php;
  pagos y cuotas en app/Academia/Pagos.php y Planes.php.
- CU5 Personal docente: reglas de expedientes y asignaciones en
  app/Academia/Gestion.php.
- CU6 Asistencia y honorarios: horarios, asistencias y acciones liquidar y aprobar
  en app/Academia/Gestion.php.
- CU7 Calidad docente: criterios y evaluaciones en app/Academia/Gestion.php.
- CU8 Estadísticas y auditoría: app/Academia/Estadisticas.php y Auditoria.php.

Los comentarios CU1 a CU8 identifican los bloques principales.
La vista común está en resources/js/Pages/Modulo.vue; las rutas están en
routes/web.php y el guardado general en AcademiaController.php y Gestion.php.

## Comprobaciones locales

npm test
php vendor/bin/phpunit

Algunas pruebas PHP requieren una base PostgreSQL de pruebas preparada.
No uses la base compartida para ejecutar pruebas que escriban datos.

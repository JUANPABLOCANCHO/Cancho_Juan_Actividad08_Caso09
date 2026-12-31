# Actividad 08 – Caso 09: Invitaciones de un plan familiar
Juan Pablo Cancho Carcasi – Taller de Programación Web

## Instalación local
PHP 8.1 o superior, MySQL/MariaDB con InnoDB y Composer. Copiar `spotify_caso09` a `C:\xampp\htdocs`. Iniciar Apache y MySQL. Solo en una instalación nueva, importar en orden `sql/01-esquema.sql`, `sql/02-datos.sql` y `sql/03-resumen.sql`. Si la base ya existe y tiene evidencias, no volver a importar las semillas. En CMD, desde la carpeta, ejecutar `composer install`. Abrir `http://localhost/spotify_caso09/public/index.php`.

La configuración de XAMPP es local (root sin clave); no usar en producción. `config/conexion.ejemplo.php` describe la configuración. `config/reloj_local.php` fija 17:59 para la demostración local; cambiar a `null` para hora real del servidor. Las fechas son ficticias del caso, no las condiciones comerciales de Spotify.

## Cuentas de prueba
Contraseña común de prueba: `Familia09!`. Operador: `operador_centro`; supervisores: `supervisor_centro`, `supervisor_centro2`, `supervisor_sur`; auditoría: `auditoria_centro`, `auditoria_sur`; operador Sur: `operador_sur`.

## Pruebas y reinicio
Los scripts CLI crean bases `spotify_caso09_pruebas_*` y restauran las semillas en ellas. No reinician la base principal. Ejecutar desde la raíz con `C:\xampp\php\php.exe pruebas\cupo_vencimiento.php`, `pruebas\rollback.php`, `pruebas\reenvio.php`, `pruebas\concurrencia.php` (puertos 8091 y 8092 libres). P03 y P04: arrancar el servidor PHP local con `SPOTIFY_BASE_PRUEBAS` apuntando a la base aislada de P03 y sin `SPOTIFY_ESCENARIO=FLUJO`; puerto 8088. Para P04 probar supervisor Sur y autor temporalmente supervisor, restaurar rol de operador al terminar; el CSV Sur se verifica en la base principal con la confirmación Centro existente.

Para flujo de propuestas: `php pruebas/preparar_flujo.php` crea una base aislada y muestra los comandos de servidor. Devolver la solicitud como supervisor con motivo, luego ingresar como operador y reenviar. `php pruebas/flujo.php NOMBRE_BASE_AISLADA` automatiza reenvío y registro tras una devolución de la solicitud 101 en versión 2. No usar esa prueba sobre otra base ni repetirla después del éxito. `php pruebas/asociacion.php` verifica R1 sin base de datos.

## Diseño
La solicitud y el plan se bloquean antes de recalcular el cupo; también se bloquea la persona para impedir dos membresías activas. El repositorio PDO ejecuta las consultas parametrizadas dentro de una transacción. La clave única por cuenta y el hash del contenido permiten recuperar un comprobante sin duplicarlo. El procedimiento `resumen_local` filtra por sede, rol y fechas. Las vistas HTML y CSV comparten las filas y los totales.

## Evidencias
Consultar `evidencias.pdf` y `diagramas/`. Las capturas corresponden a las ejecuciones realizadas durante el desarrollo. Las fichas de relaciones incluyen extractos numerados del código y pruebas disponibles; revisar en el editor durante la defensa. El commit de Git debe ser el real tras publicar los archivos. La versión consolidada requiere una última prueba local del flujo y de Composer.

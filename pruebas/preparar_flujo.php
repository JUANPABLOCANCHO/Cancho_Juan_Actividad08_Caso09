<?php
require_once __DIR__.'/entorno.php';
try {
    $pdo = conectar();
    if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'spotify_caso09') throw new RuntimeException('No se encontro la base principal.');
    $principal = estado($pdo);
    $tablas = ['sede','persona','plan','cuenta','membresia','invitacion','solicitud','solicitud_version','detalle_solicitud','confirmacion','movimiento'];
    $esquema = [];
    foreach ($tablas as $t) $esquema[] = $pdo->query("SHOW CREATE TABLE `$t`")->fetch()['Create Table'];
    $cuentas = $pdo->query('SELECT id,usuario,clave_hash,sede_id,rol FROM cuenta ORDER BY id')->fetchAll();
    $base = 'spotify_caso09_pruebas_'.bin2hex(random_bytes(4));
    $pdo->exec("CREATE DATABASE `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$base`");
    foreach ($esquema as $sql) $pdo->exec($sql);
    $pdo->exec("INSERT INTO sede (id,nombre) VALUES (1,'Centro'),(2,'Sur')");
    $pdo->exec("INSERT INTO persona (id,nombre) VALUES (1,'Titular'),(2,'Miembro 1'),(3,'Miembro 2'),(4,'Ana'),(5,'Leo')");
    $pdo->exec("INSERT INTO plan (id,codigo,sede_id,limite) VALUES (1,'F1',1,4)");
    foreach ($cuentas as $c) escribir($pdo,'INSERT INTO cuenta (id,usuario,clave_hash,sede_id,rol) VALUES (?,?,?,?,?)',array_values($c));
    reiniciar($pdo);
    $sql = file_get_contents(__DIR__.'/../sql/03-resumen.sql');
    if (!preg_match('/CREATE PROCEDURE[\s\S]+?END\$\$/', $sql, $m)) throw new RuntimeException('Procedimiento no encontrado.');
    $pdo->exec(substr($m[0],0,-2));
    comprobar($principal === estado(conectar()), 'Base principal no modificada');
    resumen($pdo);
    echo "Base aislada: $base\n\nEjecuta estos comandos en CMD:\n";
    echo 'set "SPOTIFY_BASE_PRUEBAS='.$base.'"'.PHP_EOL;
    echo 'set "SPOTIFY_ESCENARIO=FLUJO"'.PHP_EOL;
    echo 'C:\\xampp\\php\\php.exe -S 127.0.0.1:8088 -t public'.PHP_EOL;
} catch (Throwable $e) { fwrite(STDERR,'ERROR: '.$e->getMessage().PHP_EOL); exit(1); }

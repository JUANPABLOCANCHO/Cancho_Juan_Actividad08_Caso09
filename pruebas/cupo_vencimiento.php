<?php
require_once __DIR__ . '/entorno.php';

try {
    $pdo = conectar();
    if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'spotify_caso09') throw new RuntimeException('No se encontro la base principal esperada.');
    $tablas = ['sede','persona','plan','cuenta','membresia','invitacion','solicitud','solicitud_version','detalle_solicitud','confirmacion','movimiento'];
    $esquema = [];
    foreach ($tablas as $t) $esquema[] = $pdo->query("SHOW CREATE TABLE `$t`")->fetch()['Create Table'];
    $cuentas = $pdo->query('SELECT id,usuario,clave_hash,sede_id,rol FROM cuenta ORDER BY id')->fetchAll();
    $base = 'spotify_caso09_pruebas_'.bin2hex(random_bytes(4));
    $pdo->exec("CREATE DATABASE `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$base`");
    if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== $base) throw new RuntimeException('No se pudo seleccionar la base aislada.');
    foreach ($esquema as $sql) $pdo->exec($sql);
    $pdo->exec("INSERT INTO sede (id,nombre) VALUES (1,'Centro'),(2,'Sur')");
    $pdo->exec("INSERT INTO persona (id,nombre) VALUES (1,'Titular'),(2,'Miembro 1'),(3,'Miembro 2'),(4,'Ana'),(5,'Leo')");
    $pdo->exec("INSERT INTO plan (id,codigo,sede_id,limite) VALUES (1,'F1',1,4)");
    foreach ($cuentas as $c) escribir($pdo,'INSERT INTO cuenta (id,usuario,clave_hash,sede_id,rol) VALUES (?,?,?,?,?)',array_values($c));
    $supervisor = $pdo->query('SELECT id,rol,sede_id FROM cuenta WHERE id=2')->fetch();
    if (!$supervisor || $supervisor['rol']!=='supervisor' || (int)$supervisor['sede_id']!==1) throw new RuntimeException('Cuenta de prueba incorrecta.');
    echo "Base aislada: $base\n\nP01 - Ultimo cupo\n";
    reiniciar($pdo);
    propuesta($pdo,102,2,5);
    resumen($pdo);
    $serv = servicio($pdo,'17:59:00');
    $id = $serv->aceptar($supervisor,101,1,'P01-ANA');
    verificarAceptada($pdo,$id,'17:59:00');
    $antes = estado($pdo);
    try {
        $serv->aceptar($supervisor,102,1,'P01-LEO');
        throw new RuntimeException('Leo fue admitido sin cupo.');
    } catch (ConflictoSolicitud $e) {
        comprobar($e->getCode()===409 && $e->getMessage()==='No hay cupos disponibles.', 'Leo rechazado: conflicto 409 por falta de cupo');
    }
    comprobar($antes===estado($pdo),'Sin cambios tras rechazar a Leo');
    resumen($pdo);
    echo "\nP02 - Antes del vencimiento\n";
    reiniciar($pdo);
    resumen($pdo);
    $id=servicio($pdo,'17:59:59')->aceptar($supervisor,101,1,'P02-ANA');
    verificarAceptada($pdo,$id,'17:59:59');
    resumen($pdo);
    echo "\nP03 - Vencimiento exacto\n";
    reiniciar($pdo);
    resumen($pdo);
    $antes=estado($pdo);
    try {
        servicio($pdo,'18:00:00')->aceptar($supervisor,101,1,'P03-ANA');
        throw new RuntimeException('Se admitio una invitacion vencida.');
    } catch (ConflictoSolicitud $e) {
        comprobar($e->getCode()===409 && $e->getMessage()==='La invitación está vencida.', 'Servicio devuelve conflicto 409 por vencimiento');
    }
    comprobar($antes===estado($pdo),'Sin cambios en las siete tablas operativas');
    resumen($pdo);
    echo "\nPruebas CLI terminadas. Base principal intacta.\n";
    echo "P03: codigo del servicio verificado; falta captura de la respuesta HTTP real.\n";
    echo "Base aislada conservada con P03: $base\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'ERROR: '.$e->getMessage().PHP_EOL); exit(1);
}

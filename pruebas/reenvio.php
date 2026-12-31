<?php
require_once __DIR__ . '/entorno.php';

function esperarConflicto(callable $operacion, string $mensaje): void
{
    try {
        $operacion();
        throw new RuntimeException('Se esperaba un conflicto.');
    } catch (ConflictoSolicitud $e) {
        comprobar($e->getCode() === 409 && $e->getMessage() === $mensaje,
            'Conflicto 409: '.$e->getMessage());
    }
}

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
    reiniciar($pdo);
    echo "Base aislada: $base\nP06 - Reenvio sin duplicados\n";
    $clave = 'P06-ANA';
    $serv = servicio($pdo, '17:59:00');
    echo "\nENVIO ORIGINAL\n";
    resumen($pdo);
    $id = $serv->aceptar($supervisor, 101, 1, $clave);
    verificarAceptada($pdo, $id, '17:59:00');
    $original = estado($pdo);
    echo "Comprobante original: $id\n";

    echo "\nREENVIO IDENTICO: misma clave, solicitud, version y detalle\n";
    $repetido = $serv->aceptar($supervisor, 101, 1, $clave);
    echo "Comprobante recuperado: $repetido\n";
    comprobar($repetido === $id, 'Se recupera el mismo comprobante');
    comprobar($original === estado($pdo), 'Sin cambios en las siete tablas operativas');

    echo "\nMISMA CLAVE CON CONTENIDO DISTINTO\n";
    // Solo en la base aislada: modificar el dato de entrada de la version 1
    // para comprobar especificamente la comparacion del hash, no solo del ID.
    escribir($pdo, 'UPDATE detalle_solicitud SET invitacion_id=2, persona_id=5 WHERE solicitud_id=101 AND version=1 AND invitacion_id=1');
    try {
        $alterado = estado($pdo);
        esperarConflicto(fn() => $serv->aceptar($supervisor, 101, 1, $clave), 'La clave ya pertenece a otro envío.');
        comprobar($alterado === estado($pdo), 'Sin escrituras tras cambiar el contenido');
    } finally {
        escribir($pdo, 'UPDATE detalle_solicitud SET invitacion_id=1, persona_id=4 WHERE solicitud_id=101 AND version=1 AND invitacion_id=2');
    }
    comprobar($original === estado($pdo), 'Detalle original restaurado en la base aislada');
    echo "\nVERSION ANTIGUA CON CLAVE NUEVA\n";
    esperarConflicto(fn() => $serv->aceptar($supervisor, 101, 1, 'P06-NUEVA'), 'Versión antigua o solicitud no disponible.');
    comprobar($original === estado($pdo), 'Sin cambios con version antigua');
    comprobar((int)$pdo->query('SELECT COUNT(*) FROM confirmacion')->fetchColumn() === 1, 'Un solo comprobante registrado');
    comprobar((int)$pdo->query('SELECT COUNT(*) FROM movimiento WHERE solicitud_id=101')->fetchColumn() === 2, 'Dos movimientos: envio y confirmacion');
    verificarAceptada($pdo, $id, '17:59:00');
    resumen($pdo);
    echo "\nP06 - CORRECTO (CLI). Base principal no modificada.\nBase aislada conservada: $base\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'ERROR: '.$e->getMessage().PHP_EOL); exit(1);
}

<?php
require_once __DIR__ . '/entorno.php';

function evidencia(PDO $pdo): void
{
    echo "SQL: SELECT COUNT(*) FROM membresia WHERE plan_id=1\n";
    echo 'Integrantes: '.$pdo->query('SELECT COUNT(*) FROM membresia WHERE plan_id=1')->fetchColumn()."\n";
    foreach (['membresia','invitacion','solicitud','solicitud_version','detalle_solicitud','confirmacion','movimiento'] as $tabla) {
        echo $tabla.': '.$pdo->query("SELECT COUNT(*) FROM `$tabla`")->fetchColumn()." filas\n";
    }
    resumen($pdo);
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
    echo "Base aislada: $base\nP05 - Fallo parcial y rollback\n\nANTES DEL FALLO\n";
    evidencia($pdo);
    $antes = estado($pdo);
    // El trigger se ejecuta al intentar la segunda escritura del servicio.
    // Comprueba que la primera (membresia de Ana) existe dentro de la transaccion.
    $pdo->exec("CREATE TRIGGER fallo_p05 BEFORE UPDATE ON invitacion FOR EACH ROW
        BEGIN
            IF NEW.id = 1 AND NEW.estado = 'Usada' THEN
                IF EXISTS (SELECT 1 FROM membresia WHERE plan_id=1 AND persona_id=4) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'P05 fallo despues de primera escritura';
                ELSE
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'P05 primera escritura no encontrada';
                END IF;
            END IF;
        END");
    $serv = servicio($pdo,'17:59:00');
    $clave = 'P05-ANA';
    try {
        try {
            $serv->aceptar($supervisor,101,1,$clave);
            throw new RuntimeException('El fallo no se produjo.');
        } catch (PDOException $ex) {
            comprobar(($ex->errorInfo[0] ?? '') === '45000' && strpos($ex->getMessage(),'P05 fallo despues de primera escritura') !== false, 'Fallo provocado despues de insertar membresia');
        }
        comprobar(!$pdo->inTransaction(), 'Transaccion cerrada tras rollback');
        comprobar($antes === estado($pdo), 'Las siete tablas operativas conservan exactamente sus filas y valores');
        echo "\nDESPUES DEL ROLLBACK\n";
        evidencia($pdo);
        comprobar((int)$pdo->query('SELECT COUNT(*) FROM membresia WHERE persona_id=4')->fetchColumn() === 0, 'Ana no quedo registrada');
        comprobar((int)$pdo->query('SELECT COUNT(*) FROM confirmacion')->fetchColumn() === 0, 'No se guardo comprobante');
    } finally {
        $pdo->exec('DROP TRIGGER IF EXISTS fallo_p05');
    }
    echo "\nREINTENTO CON LA MISMA CLAVE: $clave\n";
    $id = $serv->aceptar($supervisor,101,1,$clave);
    verificarAceptada($pdo,$id,'17:59:00');
    comprobar((int)$pdo->query('SELECT COUNT(*) FROM confirmacion')->fetchColumn()===1, 'Un solo comprobante registrado');
    evidencia($pdo);
    echo "\nP05 - CORRECTO. Base principal no modificada.\nBase aislada conservada: $base\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'ERROR: '.$e->getMessage().PHP_EOL); exit(1);
}

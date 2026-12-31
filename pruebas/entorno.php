<?php
// Pruebas de integracion locales. No escribe en la base principal.
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../src/ServicioConfirmacion.php';

if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

function comprobar(bool $ok, string $mensaje): void
{
    if (!$ok) throw new RuntimeException($mensaje);
    echo "OK $mensaje\n";
}

function escribir(PDO $pdo, string $sql, array $datos = []): void
{
    $q = $pdo->prepare($sql);
    $q->execute($datos);
}

function propuesta(PDO $pdo, int $id, int $invitacion, int $persona): void
{
    escribir($pdo, "INSERT INTO solicitud (id, plan_id, autor_id, version, estado) VALUES (?,1,1,1,'En revision')", [$id]);
    escribir($pdo, "INSERT INTO solicitud_version (solicitud_id,version,cuenta_id,fecha,estado,motivo) VALUES (?,1,1,'2026-12-30 17:59:00','En revision',NULL)", [$id]);
    escribir($pdo, 'INSERT INTO detalle_solicitud (solicitud_id,version,invitacion_id,persona_id) VALUES (?,1,?,?)', [$id,$invitacion,$persona]);
    escribir($pdo, "INSERT INTO movimiento (solicitud_id,version,cuenta_id,accion,fecha,motivo) VALUES (?,1,1,'Envio','2026-12-30 17:59:00',NULL)", [$id]);
}

function reiniciar(PDO $pdo): void
{
    if (!preg_match('/^spotify_caso09_pruebas_[a-f0-9]{8}$/D', $pdo->query('SELECT DATABASE()')->fetchColumn())) {
        throw new RuntimeException('Base de pruebas incorrecta.');
    }
    $pdo->beginTransaction();
    try {
        foreach (['confirmacion','movimiento','detalle_solicitud','solicitud_version','solicitud','membresia','invitacion'] as $t) {
            $pdo->exec("DELETE FROM `$t`");
        }
        $pdo->exec("INSERT INTO membresia (plan_id,persona_id,rol) VALUES (1,1,'Titular'),(1,2,'Miembro'),(1,3,'Miembro')");
        $pdo->exec("INSERT INTO invitacion (id,codigo,plan_id,persona_id,vence,estado) VALUES (1,'I1',1,4,'2026-12-30 18:00:00','Pendiente'),(2,'I2',1,5,'2026-12-30 18:00:00','Pendiente')");
        propuesta($pdo, 101, 1, 4);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack(); throw $e;
    }
}

function estado(PDO $pdo): array
{
    $tablas = ['membresia'=>'id','invitacion'=>'id','solicitud'=>'id','solicitud_version'=>'solicitud_id,version','detalle_solicitud'=>'id','confirmacion'=>'id','movimiento'=>'id'];
    $r = [];
    foreach ($tablas as $tabla=>$orden) $r[$tabla] = $pdo->query("SELECT * FROM `$tabla` ORDER BY $orden")->fetchAll();
    return $r;
}

function resumen(PDO $pdo): void
{
    $r = $pdo->query('SELECT p.limite, COUNT(m.id) AS integrantes FROM plan p LEFT JOIN membresia m ON m.plan_id=p.id WHERE p.id=1 GROUP BY p.id,p.limite')->fetch();
    $i = $pdo->query('SELECT codigo,estado FROM invitacion ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
    $s = $pdo->query('SELECT version,estado FROM solicitud WHERE id=101')->fetch();
    echo 'F1: '.$r['integrantes'].'/'.$r['limite'].' | I1: '.$i['I1'].' | I2: '.$i['I2'].' | 101: v'.$s['version'].' '.$s['estado']."\n";
}

function servicio(PDO $pdo, string $hora): ServicioConfirmacion
{
    return new ServicioConfirmacion(new RepositorioPDO($pdo), new Reloj(new DateTimeImmutable('2026-12-30 '.$hora, new DateTimeZone('America/Lima'))));
}

function verificarAceptada(PDO $pdo, int $id, string $hora): void
{
    $c = $pdo->query('SELECT * FROM confirmacion WHERE solicitud_id=101')->fetch();
    $s = $pdo->query('SELECT version,estado FROM solicitud WHERE id=101')->fetch();
    $i = $pdo->query('SELECT codigo,estado FROM invitacion ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
    comprobar($c && (int)$c['id']===$id && (int)$c['integrantes']===4 && (int)$c['disponibles']===0 && $c['resultado']==='Plan completo' && $c['fecha']==='2026-12-30 '.$hora, 'Comprobante: 4 integrantes, 0 cupos y hora correcta');
    comprobar((int)$s['version']===2 && $s['estado']==='Confirmado', 'Solicitud 101 confirmada en version 2');
    comprobar($i===['I1'=>'Usada','I2'=>'Pendiente'], 'I1 usada, I2 pendiente');
    comprobar((int)$pdo->query('SELECT COUNT(*) FROM membresia WHERE plan_id=1')->fetchColumn()===4 && (int)$pdo->query('SELECT COUNT(*) FROM membresia WHERE plan_id=1 AND persona_id=4')->fetchColumn()===1, 'Ana incorporada una sola vez');
}


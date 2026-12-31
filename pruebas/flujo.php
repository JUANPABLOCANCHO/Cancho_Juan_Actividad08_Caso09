<?php
require_once __DIR__.'/entorno.php';
require_once __DIR__.'/../src/ServicioPropuesta.php';
try {
    $principal = conectar(); $antes = estado($principal);
    $base = $argv[1] ?? '';
    if (!preg_match('/^spotify_caso09_pruebas_[a-f0-9]{8}$/D',$base)) throw new RuntimeException('Indica una base aislada existente.');
    $pdo = conectar(); $pdo->exec("USE `$base`");
    $s = $pdo->query('SELECT version,estado FROM solicitud WHERE id=101')->fetch();
    if (!$s || (int)$s['version']!==2 || $s['estado']!=='Por corregir') throw new RuntimeException('Se requiere solicitud 101 devuelta, version 2.');
    $repo = new RepositorioPDO($pdo);
    $reloj = new Reloj(new DateTimeImmutable('2026-12-30 17:59:00',new DateTimeZone('America/Lima')));
    $servicio = new ServicioPropuesta($repo,$reloj);
    $operador = $pdo->query('SELECT * FROM cuenta WHERE id=1')->fetch();
    $id = $servicio->ejecutar($operador,'reenviar',101,2,1,2,'');
    $s = $pdo->query('SELECT version,estado FROM solicitud WHERE id=101')->fetch();
    comprobar($id===101 && (int)$s['version']===3 && $s['estado']==='En revision','Reenvio version 3');
    $d = $pdo->query('SELECT version,invitacion_id FROM detalle_solicitud WHERE solicitud_id=101 ORDER BY version')->fetchAll(PDO::FETCH_KEY_PAIR);
    comprobar(array_map('intval',$d)===[1=>1,2=>1,3=>2],'Detalles conservados: Ana, Ana, Leo');
    $nueva=$servicio->ejecutar($operador,'registrar',0,0,1,1,'');
    comprobar($nueva!==101 && (int)$pdo->query('SELECT COUNT(*) FROM solicitud')->fetchColumn()===2,'Nueva propuesta '.$nueva);
    comprobar($antes===estado($principal),'Base principal no modificada');
    resumen($pdo); echo "FLUJO CORRECTO\n";
} catch(Throwable $e) { fwrite(STDERR,'ERROR: '.$e->getMessage().PHP_EOL); exit(1); }

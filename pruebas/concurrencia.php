<?php
require_once __DIR__.'/entorno.php';

function httpLocal(int $puerto, string $ruta, string $cookie = '', ?array $datos = null): array
{
    $headers = "Connection: close\r\n";
    if ($cookie !== '') $headers .= "Cookie: $cookie\r\n";
    $op = ['method'=>$datos === null ? 'GET' : 'POST', 'ignore_errors'=>true,
        'follow_location'=>0, 'timeout'=>15];
    if ($datos !== null) {
        $headers .= "Content-Type: application/x-www-form-urlencoded\r\n";
        $op['content'] = http_build_query($datos);
    }
    $op['header'] = $headers;
    $cuerpo = @file_get_contents("http://127.0.0.1:$puerto/$ruta", false, stream_context_create(['http'=>$op]));
    if ($cuerpo === false || empty($http_response_header)) throw new RuntimeException('Sin respuesta HTTP.');
    $codigo = (int) explode(' ', $http_response_header[0])[1];
    foreach ($http_response_header as $h) {
        if (preg_match('/^Set-Cookie:\s*(spotify09pruebas=[^;]+)/i', $h, $m)) $cookie = $m[1];
    }
    return [$codigo, $cuerpo, $cookie];
}

function campo(string $html, string $nombre): string
{
    if (!preg_match('/name="'.preg_quote($nombre, '/').'" value="([^"]+)"/', $html, $m)) throw new RuntimeException('Falta campo '.$nombre);
    return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
}

function entrar(int $puerto, string $usuario): string
{
    [$codigo,$html,$cookie] = httpLocal($puerto,'index.php');
    comprobar($codigo === 200 && $cookie !== '', 'Formulario de acceso disponible');
    [$codigo,,$cookie] = httpLocal($puerto,'index.php',$cookie,['token'=>campo($html,'token'), 'accion'=>'ingresar','usuario'=>$usuario,'clave'=>'Familia09!']);
    comprobar($codigo === 303, 'Sesion autorizada: '.$usuario);
    return $cookie;
}

function iniciarServidor(int $puerto, string $base, string $log)
{
    $libre = @stream_socket_client("tcp://127.0.0.1:$puerto", $errno, $errstr, 0.2);
    if ($libre) { fclose($libre); throw new RuntimeException("Puerto $puerto ocupado. Cierre ese servidor y reintente."); }
    $env = getenv();
    $env['SPOTIFY_BASE_PRUEBAS'] = $base;
    $env['SPOTIFY_ESCENARIO'] = 'P07';
    $proceso = proc_open([PHP_BINARY, '-S', "127.0.0.1:$puerto", '-t', __DIR__.'/../public'],
        [0=>['pipe','r'],1=>['file',$log,'a'],2=>['file',$log,'a']], $pipes, dirname(__DIR__), $env, ['bypass_shell'=>true]);
    if (!is_resource($proceso)) throw new RuntimeException('No se pudo iniciar PHP.');
    fclose($pipes[0]);
    $limite = microtime(true)+8;
    do {
        $s = @stream_socket_client("tcp://127.0.0.1:$puerto", $errno, $errstr, 0.2);
        if ($s) { fclose($s); return $proceso; }
        usleep(100000);
    } while (microtime(true)<$limite && proc_get_status($proceso)['running']);
    proc_terminate($proceso); proc_close($proceso);
    throw new RuntimeException('Servidor no disponible en '.$puerto.'; revisar '.$log);
}

function enviar(int $puerto, string $cookie, array $datos)
{
    $s = stream_socket_client("tcp://127.0.0.1:$puerto", $errno, $errstr, 5);
    if (!$s) throw new RuntimeException('No se pudo abrir socket HTTP.');
    stream_set_timeout($s,25);
    $body = http_build_query($datos);
    $peticion = "POST /index.php?vista=revision HTTP/1.1\r\nHost: 127.0.0.1:$puerto\r\nCookie: $cookie\r\nContent-Type: application/x-www-form-urlencoded\r\nContent-Length: ".strlen($body)."\r\nConnection: close\r\n\r\n".$body;
    while ($peticion !== '') {
        $n = fwrite($s,$peticion);
        if ($n === false || $n === 0) { fclose($s); throw new RuntimeException('Envio HTTP incompleto.'); }
        $peticion = substr($peticion,$n);
    }
    return $s;
}

function recibir($s): array
{
    $r = stream_get_contents($s);
    $meta = stream_get_meta_data($s);
    fclose($s);
    if ($r === false || $meta['timed_out'] || !preg_match('/^HTTP\/1\.[01] (\d{3})/', $r, $m)) throw new RuntimeException('Respuesta HTTP incompleta.');
    return [(int)$m[1], explode("\r\n\r\n",$r,2)[1] ?? ''];
}

$servidores = [];
$sockets = [];
$pdo = null;
$salida = 0;
try {
    $pdo = conectar();
    if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'spotify_caso09') throw new RuntimeException('No se encontro la base principal.');
    $tablas = ['sede','persona','plan','cuenta','membresia','invitacion','solicitud','solicitud_version','detalle_solicitud','confirmacion','movimiento'];
    $esquema = [];
    foreach ($tablas as $t) $esquema[] = $pdo->query("SHOW CREATE TABLE `$t`")->fetch()['Create Table'];
    $cuentas = $pdo->query('SELECT id,usuario,clave_hash,sede_id,rol FROM cuenta ORDER BY id')->fetchAll();
    $principal = estado($pdo);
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
    $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.$base;
    if (!mkdir($dir)) throw new RuntimeException('No se pudo crear carpeta temporal.');
    echo "P07 - Concurrencia HTTP\nBase aislada: $base\nANTES: "; resumen($pdo);
    $servidores[] = iniciarServidor(8091,$base,$dir.'/servidor1.log');
    $servidores[] = iniciarServidor(8092,$base,$dir.'/servidor2.log');
    $c1 = entrar(8091,'supervisor_centro');
    $c2 = entrar(8092,'supervisor_centro2');
    comprobar($c1 !== $c2,'Dos sesiones diferentes');
    [$h1,$v1] = httpLocal(8091,'index.php?vista=revision',$c1);
    [$h2,$v2] = httpLocal(8092,'index.php?vista=revision',$c2);
    comprobar($h1===200 && $h2===200 && campo($v1,'version')==='1' && campo($v2,'version')==='1','Ambas sesiones cargan la version 1');
    $k1=campo($v1,'clave_envio'); $k2=campo($v2,'clave_envio');
    comprobar($k1!==$k2,'Claves de envio diferentes');
    $d1=['token'=>campo($v1,'token'),'accion'=>'confirmar','solicitud'=>101,'version'=>1,'clave_envio'=>$k1];
    $d2=['token'=>campo($v2,'token'),'accion'=>'confirmar','solicitud'=>101,'version'=>1,'clave_envio'=>$k2];
    // Barrera: retener la fila hasta observar los dos POST esperando el bloqueo.
    $pdo->beginTransaction();
    $pdo->query('SELECT id FROM solicitud WHERE id=101 FOR UPDATE')->fetch();
    $sockets[] = enviar(8091,$c1,$d1);
    $sockets[] = enviar(8092,$c2,$d2);
    $limite = microtime(true)+10;
    do {
        $esperando = [];
        foreach ($pdo->query('SHOW FULL PROCESSLIST')->fetchAll() as $p) {
            $info = $p['Info'] ?? '';
            if ($p['db']===$base && stripos($info,'FROM solicitud WHERE id')!==false && stripos($info,'FOR UPDATE')!==false) $esperando[]=$p['Id'];
        }
        if (count($esperando)>=2) break;
        usleep(100000);
    } while (microtime(true)<$limite);
    comprobar(count($esperando)===2,'Dos conexiones MySQL bloqueadas simultaneamente en solicitud 101');
    $pdo->commit();
    [$a,$htmlA]=recibir(array_shift($sockets));
    [$b,$htmlB]=recibir(array_shift($sockets));
    echo "supervisor_centro: HTTP $a\nsupervisor_centro2: HTTP $b\n";
    $codigos=[$a,$b]; sort($codigos);
    comprobar($codigos===[303,409],'Un POST confirma (303) y el otro recibe 409');
    comprobar(strpos($a===409?$htmlA:$htmlB,'Versión antigua o solicitud no disponible.')!==false,'El rechazo corresponde a la version antigua');
    $c=$pdo->query('SELECT * FROM confirmacion WHERE solicitud_id=101')->fetch();
    comprobar($c && (int)$c['cuenta_id']===($a===303?2:7),'Comprobante pertenece al supervisor ganador');
    verificarAceptada($pdo,(int)$c['id'],'17:59:00');
    comprobar((int)$pdo->query('SELECT COUNT(*) FROM confirmacion')->fetchColumn()===1,'Un solo comprobante');
    comprobar((int)$pdo->query('SELECT COUNT(*) FROM solicitud_version WHERE solicitud_id=101')->fetchColumn()===2,'Dos versiones conservadas');
    $historial=$pdo->query('SELECT m.version,m.accion,c.usuario FROM movimiento m JOIN cuenta c ON c.id=m.cuenta_id WHERE solicitud_id=101 ORDER BY m.id')->fetchAll();
    comprobar(count($historial)===2 && $historial[0]['accion']==='Envio' && $historial[1]['accion']==='Confirmacion','Historial: un envio y una confirmacion');
    foreach ($historial as $h) echo implode(' | ',$h)."\n";
    $aud=entrar(8091,'auditoria_centro');
    $url='index.php?vista=auditoria&desde=2026-12-30&hasta=2026-12-30';
    [$hh,$html]=httpLocal(8091,$url,$aud);
    [$hc,$csv]=httpLocal(8091,$url.'&formato=csv',$aud);
    $fila=['Centro','2026-12-30','101','F1','4','0','Plan completo'];
    $filas=array_map(fn($l)=>str_getcsv($l,',','"',''),preg_split('/\r?\n/',trim($csv)));
    comprobar($hh===200 && $hc===200 && count($filas)===3 && $filas[1]===$fila && $filas[2]===['TOTAL','','1','','4','0',''],'CSV: una confirmacion y totales correctos');
    $tr='<tr>'; foreach($fila as $v) $tr.='<td>'.htmlspecialchars($v,ENT_QUOTES,'UTF-8').'</td>'; $tr.='</tr>';
    comprobar(strpos($html,$tr)!==false && strpos($html,'<tr><th>TOTAL</th><th></th><th>1</th><th></th><th>4</th><th>0</th><th></th></tr>')!==false,'HTML y CSV coinciden con MySQL');
    echo "CSV:\n$csv\nDESPUES: "; resumen($pdo);
    comprobar($principal===estado(conectar()),'Base principal no modificada');
    echo "P07 - CORRECTO. Base aislada conservada: $base\n";
    // Conservar solamente reportes, sin cookies ni tokens de las sesiones.
    $destino=__DIR__.'/../evidencias'; if (!is_dir($destino)) mkdir($destino);
    file_put_contents($destino.'/P07-resumen.csv',$csv);
} catch (Throwable $e) {
    fwrite(STDERR,'ERROR: '.$e->getMessage().PHP_EOL); $salida=1;
} finally {
    if ($pdo && $pdo->inTransaction()) $pdo->rollBack();
    foreach ($sockets as $s) if (is_resource($s)) fclose($s);
    foreach ($servidores as $p) { proc_terminate($p); proc_close($p); }
}
exit($salida);

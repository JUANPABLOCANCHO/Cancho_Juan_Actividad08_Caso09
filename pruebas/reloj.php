<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../src/Reloj.php';

$vence = conectar()->query("SELECT vence FROM invitacion WHERE codigo = 'I1'")->fetchColumn();
if ($vence === false) {
    fwrite(STDERR, "No existe la invitacion I1.\n");
    exit(1);
}

$zona = new DateTimeZone('America/Lima');
$limite = new DateTimeImmutable($vence, $zona);
$casos = [
    [$limite->modify('-1 minute'), true],
    [$limite->modify('-1 second'), true],
    [$limite, false],
];
$correcto = true;
echo 'Vencimiento I1: ' . $vence . PHP_EOL;
foreach ($casos as [$hora, $esperado]) {
    $reloj = new Reloj($hora);
    $real = $reloj->vigente($vence);
    $ok = $real === $esperado;
    $correcto = $correcto && $ok;
    echo ($ok ? 'OK ' : 'ERROR ') . $hora->format('H:i:s') . ' - ' . ($real ? 'Vigente' : 'Vencida') . PHP_EOL;
}
echo 'Validacion de hora solamente. Sin escrituras en MySQL.' . PHP_EOL;
exit($correcto ? 0 : 1);

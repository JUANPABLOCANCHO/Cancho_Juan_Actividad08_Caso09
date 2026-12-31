<?php
require_once __DIR__ . '/ServicioConfirmacion.php';

function relojWeb(): Reloj
{
    $hora = require __DIR__ . '/../config/reloj_local.php';
    if (basePruebasWeb() !== null) {
        $hora = in_array(getenv('SPOTIFY_ESCENARIO'), ['P07','FLUJO'], true)
            ? '2026-12-30 17:59:00' : '2026-12-30 18:00:00';
    }
    if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) $hora = null;
    return new Reloj($hora === null ? null : new DateTimeImmutable($hora, new DateTimeZone('America/Lima')));
}

function procesarConfirmacion(PDO $pdo, ?array $cuenta, array $datos): int
{
    if (!$cuenta) throw new ConflictoSolicitud('Debe iniciar sesión.', 403);
    $id = filter_var($datos['solicitud'] ?? null, FILTER_VALIDATE_INT);
    $version = filter_var($datos['version'] ?? null, FILTER_VALIDATE_INT);
    $clave = $datos['clave_envio'] ?? null;
    if ($id === false || $version === false || !is_string($clave)) throw new ConflictoSolicitud('Datos inválidos.', 400);
    $servicio = new ServicioConfirmacion(new RepositorioPDO($pdo), relojWeb());
    return $servicio->aceptar($cuenta, $id, $version, $clave);
}

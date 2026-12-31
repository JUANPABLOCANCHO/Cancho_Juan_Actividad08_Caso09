<?php
if (is_file(__DIR__ . '/../vendor/autoload.php')) require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Plan.php';
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../src/Sesion.php';
require_once __DIR__ . '/../src/ControladorConfirmacion.php';
require_once __DIR__ . '/../src/Reporte.php';
require_once __DIR__ . '/../src/ServicioPropuesta.php';
iniciarSesion();

function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

$error = false;
$mensaje = '';
$exito = false;
$comprobante = null;
$cuenta = null;
$vista = $_GET['vista'] ?? 'plan';
if (!is_string($vista)) $vista = 'plan';
$secciones = ['plan'=>'Plan familiar','revision'=>'Revisión','auditoria'=>'Auditoría','pruebas'=>'Pruebas'];
$solicitudId = filter_var($_GET['solicitud'] ?? 101, FILTER_VALIDATE_INT) ?: 101;
$listaSolicitudes = [];
$versiones = [];
$plan = null;
$integrantes = [];
$invitaciones = [];
$solicitud = null;
$propuestas = [];
$historial = [];
$filasReporte = [];
$desde = $_GET['desde'] ?? '2026-12-30';
$hasta = $_GET['hasta'] ?? '2026-12-30';
$reporteValido = false;
try {
    $pdo = conectar();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!tokenValido($_POST['token'] ?? null)) {
            http_response_code(403);
            $mensaje = 'Solicitud no válida (HTTP 403).';
        } elseif (($_POST['accion'] ?? '') === 'salir') {
            cerrarSesion();
            header('Location: index.php', true, 303);
            exit;
        } elseif (($_POST['accion'] ?? '') === 'ingresar' && !isset($_SESSION['cuenta_id'])) {
            $usuario = $_POST['usuario'] ?? '';
            $clave = $_POST['clave'] ?? '';
            if (is_string($usuario) && is_string($clave) && autenticar($pdo, trim($usuario), $clave)) {
                header('Location: index.php', true, 303);
                exit;
            }
            $mensaje = 'Usuario o contraseña incorrectos.';
            http_response_code(401);
        } elseif (($_POST['accion'] ?? '') === 'confirmar') {
            try {
                $numero = procesarConfirmacion($pdo, cuentaActual($pdo), $_POST);
                $_SESSION['mensaje_exito'] = 'Confirmación registrada. Comprobante #' . $numero;
                header('Location: index.php?vista=revision&solicitud=' . (int)$_POST['solicitud'], true, 303);
                exit;
            } catch (ConflictoSolicitud $ex) {
                http_response_code($ex->getCode());
                $mensaje = $ex->getMessage() . ' (HTTP ' . $ex->getCode() . ').';
                $vista = 'revision';
                $solicitudId = (int)($_POST['solicitud'] ?? 101);
            } catch (PDOException $ex) {
                $codigo = (string)$ex->getCode();
                http_response_code(in_array($codigo, ['23000','40001'], true) ? 409 : 500);
                $mensaje = 'No se registró la confirmación. La transacción fue revertida.';
                error_log($ex->getMessage());
                $vista = 'revision';
            }
        } elseif (in_array($_POST['accion'] ?? '', ['registrar','devolver','reenviar'], true)) {
            try {
                $actor = cuentaActual($pdo);
                if (!$actor) throw new ConflictoSolicitud('Debe iniciar sesión.',403);
                $motivo = $_POST['motivo'] ?? '';
                if (!is_string($motivo)) throw new ConflictoSolicitud('Motivo inválido.',400);
                $solicitudId = (int)($_POST['solicitud'] ?? 101);
                $servicio = new ServicioPropuesta(new RepositorioPDO($pdo),relojWeb());
                $solicitudId = $servicio->ejecutar($actor,$_POST['accion'],$solicitudId,(int)($_POST['version'] ?? 0),(int)($_POST['plan'] ?? 0),(int)($_POST['invitacion'] ?? 0),$motivo);
                $_SESSION['mensaje_exito'] = 'Propuesta actualizada correctamente.';
                header('Location: index.php?vista=revision&solicitud='.$solicitudId,true,303);
                exit;
            } catch (ConflictoSolicitud $ex) {
                http_response_code($ex->getCode());
                $mensaje = $ex->getMessage().' (HTTP '.$ex->getCode().').';
                $vista = 'revision';
            }
        } else {
            http_response_code(400);
            $mensaje = 'Operación no disponible.';
        }
    }
    $cuenta = cuentaActual($pdo);
    if (isset($_SESSION['mensaje_exito'])) {
        $mensaje = $_SESSION['mensaje_exito'];
        $exito = true;
        unset($_SESSION['mensaje_exito']);
    }
    if ($cuenta) {
        if ($cuenta['rol'] !== 'auditoria') unset($secciones['auditoria']);
        if ($cuenta['rol'] !== 'supervisor' || (int) $cuenta['sede_id'] !== 1) unset($secciones['pruebas']);
        if (!isset($secciones[$vista])) {
            http_response_code(403);
            $mensaje = 'No tiene acceso a esta sección (HTTP 403).';
            $vista = 'denegado';
        }
    }
    if ($cuenta && $vista === 'auditoria' && $cuenta['rol'] === 'auditoria') {
        if (!is_string($desde) || !is_string($hasta) || !fechaValida($desde) || !fechaValida($hasta) || $desde > $hasta) {
            http_response_code(400);
            $mensaje = 'Selecciona un periodo de fechas válido.';
            $desde = $hasta = '2026-12-30';
        } else {
            $filasReporte = resumenLocal($pdo, $cuenta, $desde, $hasta);
            $reporteValido = true;
            if (($_GET['formato'] ?? '') === 'csv') {
                header('Content-Type: text/csv; charset=UTF-8');
                header('Content-Disposition: attachment; filename="resumen.csv"');
                header('Cache-Control: no-store');
                (new ReporteCSV($filasReporte))->mostrar();
                exit;
            }
        }
    }
    if ($cuenta && in_array($vista, ['plan','revision'], true)) {
    $consulta = $pdo->prepare('SELECT p.id, p.codigo, p.limite, s.nombre AS sede FROM plan p JOIN sede s ON s.id = p.sede_id WHERE p.codigo = ? AND p.sede_id = ?');
    $consulta->execute(['F1', $cuenta['sede_id']]);
    $plan = $consulta->fetch();
    if ($plan) {
        $consulta = $pdo->prepare('SELECT p.nombre, m.rol FROM membresia m JOIN persona p ON p.id = m.persona_id WHERE m.plan_id = ? ORDER BY m.id');
        $consulta->execute([$plan['id']]);
        $integrantes = $consulta->fetchAll();
        $consulta = $pdo->prepare('SELECT i.id, i.codigo, p.nombre, i.vence, i.estado FROM invitacion i JOIN persona p ON p.id = i.persona_id WHERE i.plan_id = ? ORDER BY i.id');
        $consulta->execute([$plan['id']]);
        $invitaciones = $consulta->fetchAll();
        $consulta = $pdo->prepare('SELECT id,version,estado FROM solicitud WHERE plan_id=? ORDER BY id');
        $consulta->execute([$plan['id']]);
        $listaSolicitudes = $consulta->fetchAll();
        $consulta = $pdo->prepare('SELECT s.id, s.version, s.estado, s.autor_id, v.fecha FROM solicitud s JOIN solicitud_version v ON v.solicitud_id = s.id AND v.version = s.version WHERE s.id = ? AND s.plan_id = ?');
        $consulta->execute([$solicitudId, $plan['id']]);
        $solicitud = $consulta->fetch();
        if ($solicitud) {
            $consulta = $pdo->prepare('SELECT i.codigo, p.nombre FROM detalle_solicitud d JOIN invitacion i ON i.id = d.invitacion_id JOIN persona p ON p.id = d.persona_id WHERE d.solicitud_id = ? AND d.version = ? ORDER BY d.id');
            $consulta->execute([$solicitud['id'], $solicitud['version']]);
            $propuestas = $consulta->fetchAll();
            $consulta = $pdo->prepare('SELECT m.version, m.accion, c.usuario, m.fecha, m.motivo FROM movimiento m JOIN cuenta c ON c.id = m.cuenta_id WHERE m.solicitud_id = ? ORDER BY m.id');
            $consulta->execute([$solicitud['id']]);
            $historial = $consulta->fetchAll();
            $consulta = $pdo->prepare('SELECT v.version,v.estado,v.motivo,i.codigo,p.nombre FROM solicitud_version v LEFT JOIN detalle_solicitud d ON d.solicitud_id=v.solicitud_id AND d.version=v.version LEFT JOIN invitacion i ON i.id=d.invitacion_id LEFT JOIN persona p ON p.id=d.persona_id WHERE v.solicitud_id=? ORDER BY v.version,d.id');
            $consulta->execute([$solicitud['id']]);
            $versiones = $consulta->fetchAll();
            $consulta = $pdo->prepare('SELECT * FROM confirmacion WHERE solicitud_id = ?');
            $consulta->execute([$solicitud['id']]);
            $comprobante = $consulta->fetch();
        }
    }
    }
} catch (PDOException | RuntimeException $ex) {
    http_response_code(500);
    $error = true;
    error_log($ex->getMessage());
}
$limite = (int) ($plan['limite'] ?? 0);
$ocupados = count($integrantes);
$libres = max(0, $limite - $ocupados);
$modeloPlan = new Plan((int)($plan['id'] ?? 0));
foreach ($invitaciones as $i) $modeloPlan->vincular(new Invitacion((int)$i['id'], (int)$plan['id'], $i['estado']));
$pendientes = $modeloPlan->pendientes();
$porcentaje = $limite > 0 ? min(100, 100 * $ocupados / $limite) : 0;
$vencimientos = array_unique(array_column($invitaciones, 'vence'));
$vence = count($vencimientos) === 1 ? substr(reset($vencimientos), 11, 5) : 'Ver detalle';
$pruebas = ['P01' => 'Último cupo', 'P02' => 'Antes del vencimiento', 'P03' => 'Vencimiento exacto', 'P04' => 'Permisos', 'P05' => 'Rollback', 'P06' => 'Reenvío', 'P07' => 'Concurrencia'];
require __DIR__ . '/../vistas/panel.php';

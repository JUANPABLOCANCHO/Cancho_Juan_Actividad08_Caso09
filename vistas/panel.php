<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Plan familiar | Caso 09</title><link rel="stylesheet" href="estilos.css"></head>
<body><header><div class="marca"><span class="logo">♫</span><div><small>IESTP BENJAMÍN FRANKLIN · ACTIVIDAD 08</small><h1>Plan familiar <span>/ Invitaciones</span></h1></div></div><span class="tag">Caso 09</span></header>
<main>
<?php if (PHP_SAPI === 'cli-server' && !$error): ?><p class="aviso">Entorno aislado de pruebas · <?= e(basePruebasWeb()) ?> · Reloj de prueba: <?= e(relojWeb()->ahora()->format('Y-m-d H:i:s')) ?></p><?php endif; ?>
<?php if ($mensaje !== ''): ?><p role="alert" class="mensaje <?= $exito ? 'exito' : '' ?>"><?= e($mensaje) ?></p><?php endif; ?>
<?php if ($error): ?>
<section><h2>Conexión no disponible</h2><p>Verifica MySQL y la configuración local.</p></section>
<?php elseif (!$cuenta): ?>
<section class="acceso"><h2>Iniciar sesión</h2><p class="muted">Ingresa con una cuenta local de práctica.</p>
<form method="post" action="index.php">
<input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
<label for="usuario">Usuario</label><input id="usuario" name="usuario" autocomplete="username" required maxlength="50">
<label for="clave">Contraseña</label><input id="clave" name="clave" type="password" autocomplete="current-password" required>
<div class="acciones"><button class="boton" name="accion" value="ingresar">Ingresar</button></div>
</form></section>
<?php else: ?>
<div class="fila sesion"><div><strong><?= e($cuenta['usuario']) ?></strong><p class="muted"><?= e($cuenta['sede']) ?> · <?= e($cuenta['rol']) ?></p></div><form method="post" action="index.php"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>"><button name="accion" value="salir">Salir</button></form></div>
<nav aria-label="Secciones">
<?php foreach ($secciones as $id=>$nombre): ?>
<a class="<?= $vista === $id ? 'activo' : '' ?>" href="?vista=<?= $id ?>"><?= $nombre ?></a>
<?php endforeach; ?>
</nav><p class="aviso"><?= $error ? "No se pudo consultar MySQL. Revisa la conexión y las tablas." : "Consulta local de MySQL · sesión activa." ?></p>
<?php if ($vista === 'denegado'): ?>
<section><h2>Acceso restringido</h2><p>Utiliza una sección autorizada.</p></section>
<?php elseif ($vista === 'plan' && !$plan): ?>
<section><h2>Plan no encontrado</h2><p>No hay un plan F1 registrado para tu sede.</p></section>
<?php elseif ($vista === 'plan'): ?>
<section><div class="fila"><div><small>SEDE <?= e($plan['sede']) ?></small><h2>Plan familiar <?= e($plan['codigo']) ?></h2></div><span class="tag verde"><?= $libres ?> cupo(s) disponible(s)</span></div><div class="indicadores"><article><small>Integrantes</small><strong><?= $ocupados ?> / <?= $limite ?></strong><div class="barra"><i style="width:<?= $porcentaje ?>%"></i></div></article><article><small>Invitaciones pendientes</small><strong><?= $pendientes ?></strong></article><article><small>Vencimiento</small><strong><?= e($vence) ?></strong></article></div><h3>Integrantes actuales</h3><div class="miembros"><?php foreach ($integrantes as $m): ?><div><span class="avatar">●</span><?= e($m['nombre']) ?></div><?php endforeach; ?><?php for ($n = 0; $n < $libres; $n++): ?><div class="libre"><span class="avatar">+</span>Disponible</div><?php endfor; ?></div></section>
<section><h2>Invitaciones del plan</h2><div class="tabla"><table><thead><tr><th>Código</th><th>Invitado</th><th>Vence</th><th>Estado</th></tr></thead><tbody><?php foreach ($invitaciones as $i): ?><tr><td><?= e($i['codigo']) ?></td><td><?= e($i['nombre']) ?></td><td><?= e($i['vence']) ?></td><td><span class="tag"><?= e($i['estado']) ?></span></td></tr><?php endforeach; ?></tbody></table></div><?php if ($listaSolicitudes): ?><h3>Solicitudes del plan</h3><?php foreach ($listaSolicitudes as $sol): ?><p><a class="boton" href="?vista=revision&amp;solicitud=<?= e($sol['id']) ?>">Ver propuesta <?= e($sol['id']) ?></a> · v<?= e($sol['version']) ?> · <?= e($sol['estado']) ?></p><?php endforeach; ?><?php endif; ?>
<?php if ($cuenta['rol'] === 'operador' && $pendientes): ?><h3>Registrar propuesta</h3><form method="post" action="?vista=plan"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>"><input type="hidden" name="plan" value="<?= e($plan['id']) ?>"><label>Invitación pendiente</label><select name="invitacion" required><?php foreach ($invitaciones as $i): if ($i['estado'] !== 'Pendiente') continue; ?><option value="<?= e($i['id']) ?>"><?= e($i['codigo'].' · '.$i['nombre']) ?></option><?php endforeach; ?></select><button class="boton" name="accion" value="registrar">Enviar a revisión</button></form><?php endif; ?></section>
<?php elseif ($vista === 'revision' && !$solicitud): ?>
<section><h2>Solicitud no encontrada</h2><p>No hay una solicitud 101 disponible para tu sede.</p></section>
<?php elseif ($vista === 'revision'): ?>
<section><div class="fila"><div><small>SOLICITUD <?= e($solicitud['id']) ?> · VERSIÓN <?= e($solicitud['version']) ?></small><h2>Revisión de aceptación</h2></div><span class="tag"><?= e($solicitud['estado']) ?></span></div><div class="indicadores"><article><small>Plan</small><strong><?= e($plan['codigo']) ?></strong></article><article><small>Invitación propuesta</small><strong><?php foreach ($propuestas as $d): ?><?= e($d['codigo'] . ' · ' . $d['nombre']) ?><br><?php endforeach; ?></strong></article><article><small>Hora de la versión</small><strong><?= e(substr($solicitud['fecha'], 11, 5)) ?></strong></article></div><?php if ($comprobante): ?>
<h3>Comprobante #<?= e($comprobante['id']) ?></h3><div class="indicadores"><article><small>Integrantes</small><strong><?= e($comprobante['integrantes']) ?> / <?= $limite ?></strong></article><article><small>Cupos libres</small><strong><?= e($comprobante['disponibles']) ?></strong></article><article><small>Resultado</small><strong><?= e($comprobante['resultado']) ?></strong></article></div><p>Fecha de confirmación: <?= e($comprobante['fecha']) ?></p>
<?php elseif ($cuenta['rol'] === 'supervisor' && (int)$cuenta['id'] !== (int)$solicitud['autor_id'] && $solicitud['estado'] === 'En revision'): ?>
<h3>Decisión del supervisor</h3>
<p class="muted">Hora de control del servidor: <?= e(relojWeb()->ahora()->format('Y-m-d H:i:s')) ?>. En la práctica local puede estar fijada en config/reloj_local.php.</p>
<form method="post" action="?vista=revision&amp;solicitud=<?= e($solicitud['id']) ?>"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>"><input type="hidden" name="solicitud" value="<?= e($solicitud['id']) ?>"><input type="hidden" name="version" value="<?= e($solicitud['version']) ?>"><input type="hidden" name="clave_envio" value="<?= e(bin2hex(random_bytes(16))) ?>"><div class="acciones"><button class="boton" name="accion" value="confirmar">Confirmar</button></div></form>
<form method="post" action="?vista=revision&amp;solicitud=<?= e($solicitud['id']) ?>"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>"><input type="hidden" name="solicitud" value="<?= e($solicitud['id']) ?>"><input type="hidden" name="version" value="<?= e($solicitud['version']) ?>"><label>Motivo de devolución</label><textarea name="motivo" maxlength="255" required></textarea><div class="acciones"><button name="accion" value="devolver">Devolver para corrección</button></div></form>
<?php elseif ($cuenta['rol'] === 'operador' && (int)$cuenta['id'] === (int)$solicitud['autor_id'] && $solicitud['estado'] === 'Por corregir'): ?>
<h3>Corregir propuesta</h3><form method="post" action="?vista=revision&amp;solicitud=<?= e($solicitud['id']) ?>"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>"><input type="hidden" name="solicitud" value="<?= e($solicitud['id']) ?>"><input type="hidden" name="version" value="<?= e($solicitud['version']) ?>"><label>Seleccionar invitación</label><select name="invitacion" required><?php foreach ($invitaciones as $i): if ($i['estado'] !== 'Pendiente') continue; ?><option value="<?= e($i['id']) ?>"><?= e($i['codigo'].' · '.$i['nombre']) ?></option><?php endforeach; ?></select><button class="boton" name="accion" value="reenviar">Corregir y reenviar</button></form>
<?php else: ?><p class="muted">Consulta de solo lectura. No tiene permiso para confirmar esta solicitud.</p><?php endif; ?></section><section><h2>Historial y versiones</h2><?php foreach ($historial as $h): ?><p>Versión <?= e($h['version']) ?> · <?= e($h['accion']) ?> · <?= e($h['usuario']) ?> · <?= e($h['fecha']) ?><?= $h['motivo'] ? ' · '.e($h['motivo']) : '' ?></p><?php endforeach; ?><h3>Detalles conservados</h3><?php foreach ($versiones as $v): ?><p>Versión <?= e($v['version']) ?> · <?= e($v['estado']) ?> · <?= e($v['codigo'].' '.$v['nombre']) ?><?= $v['motivo'] ? ' · '.e($v['motivo']) : '' ?></p><?php endforeach; ?></section>
<?php elseif ($vista === 'auditoria'): ?>
<section><h2>Resumen por sede y fecha</h2>
<form method="get" action="index.php">
<input type="hidden" name="vista" value="auditoria">
<div class="filtros"><div><label for="sede">Sede</label><input id="sede" value="<?= e($cuenta['sede']) ?>" readonly></div>
<div><label for="desde">Desde</label><input id="desde" name="desde" type="date" value="<?= e($desde) ?>" required></div>
<div><label for="hasta">Hasta</label><input id="hasta" name="hasta" type="date" value="<?= e($hasta) ?>" required></div></div>
<div class="acciones"><button class="boton" name="formato" value="html">Consultar</button><button name="formato" value="csv">Exportar CSV</button></div>
</form>
<?php if ($reporteValido) (new ReporteHTML($filasReporte))->mostrar(); ?>
<p class="muted">Una fila por confirmación. El total cuenta operaciones y suma sus integrantes y cupos, no personas distintas.</p>
</section>
<?php else: ?>
<section><h2>Pruebas de la actividad</h2><p class="muted">Escenarios del enunciado. Consulta los resultados obtenidos desde CMD.</p><div class="pruebas"><?php foreach ($pruebas as $p=>$texto): ?><article><small><?= $p ?></small><h3><?= $texto ?></h3><span class="tag">Prueba CLI / HTTP</span></article><?php endforeach; ?></div></section>
<?php endif; ?>
<?php if ($cuenta && $vista === 'revision' && PHP_SAPI === 'cli-server' && $cuenta['rol'] === 'supervisor' && ((int)$cuenta['sede_id'] === 2 || (int)$cuenta['id'] === 1)): ?>
<section><small>LABORATORIO · P04</small><h2>Prueba de permisos de confirmación</h2><p>Solicitud de prueba 101, versión 1. El servidor debe rechazar la operación con HTTP 403.</p>
<form method="post" action="?vista=revision"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>"><input type="hidden" name="solicitud" value="101"><input type="hidden" name="version" value="1"><input type="hidden" name="clave_envio" value="<?= e(bin2hex(random_bytes(16))) ?>"><div class="acciones"><button class="boton" name="accion" value="confirmar">Intentar confirmar (P04)</button></div></form></section>
<?php endif; ?>
<?php endif; ?>
<footer>Taller de Programación Web · Juan Pablo Cancho Carcasi</footer></main></body></html>

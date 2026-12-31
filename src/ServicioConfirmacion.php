<?php
require_once __DIR__ . '/RepositorioConfirmacion.php';
require_once __DIR__ . '/Reloj.php';

final class ConflictoSolicitud extends RuntimeException {}

final class ServicioConfirmacion
{
    public function __construct(private RepositorioConfirmacion $repo, private Reloj $reloj) {}

    public function aceptar(array $cuenta, int $id, int $version, string $clave): int
    {
        if ($cuenta['rol'] !== 'supervisor') throw new ConflictoSolicitud('No tiene permiso para confirmar.', 403);
        if ($id < 1 || $version < 1 || !preg_match('/^[a-zA-Z0-9_-]{1,80}$/D', $clave)) {
            throw new ConflictoSolicitud('Datos de confirmación inválidos.', 400);
        }
        $r = $this->repo;
        $r->iniciar();
        try {
            $s = $r->fila('SELECT * FROM solicitud WHERE id = ? FOR UPDATE', [$id]);
            if (!$s) throw new ConflictoSolicitud('Solicitud no encontrada.', 404);
            // El plan es el recurso común a todas sus invitaciones.
            $p = $r->fila('SELECT * FROM plan WHERE id = ? FOR UPDATE', [$s['plan_id']]);
            if (!$p || (int)$p['sede_id'] !== (int)$cuenta['sede_id'] || (int)$s['autor_id'] === (int)$cuenta['id']) {
                throw new ConflictoSolicitud('No tiene acceso a esta solicitud.', 403);
            }
            $detalle = $r->filas('SELECT invitacion_id, persona_id FROM detalle_solicitud WHERE solicitud_id = ? AND version = ? ORDER BY invitacion_id FOR UPDATE', [$id, $version]);
            $hash = hash('sha256', json_encode([$id, $version, $detalle], JSON_THROW_ON_ERROR));
            $previo = $r->fila('SELECT * FROM confirmacion WHERE cuenta_id = ? AND clave = ? FOR UPDATE', [$cuenta['id'], $clave]);
            // Un reenvío idéntico recupera el comprobante aun si la versión cambió.
            if ($previo) {
                if ((int)$previo['solicitud_id'] !== $id || (int)$previo['version_origen'] !== $version || !hash_equals($previo['datos_hash'], $hash)) {
                    throw new ConflictoSolicitud('La clave ya pertenece a otro envío.', 409);
                }
                $r->confirmar();
                return (int)$previo['id'];
            }
            if ((int)$s['version'] !== $version || $s['estado'] !== 'En revision' || !$detalle) {
                throw new ConflictoSolicitud('Versión antigua o solicitud no disponible.', 409);
            }
            // Leer membresías vigentes bajo el bloqueo del plan.
            $miembros = $r->filas('SELECT id FROM membresia WHERE plan_id = ? FOR UPDATE', [$p['id']]);
            $total = count($miembros);
            $limite = (int)$p['limite'];
            if ($total + count($detalle) > $limite) throw new ConflictoSolicitud('No hay cupos disponibles.', 409);
            $ahora = $this->reloj->ahora();
            $fecha = $ahora->format('Y-m-d H:i:s');
            $personas = [];
            foreach ($detalle as $d) {
                $i = $r->fila('SELECT * FROM invitacion WHERE id = ? FOR UPDATE', [$d['invitacion_id']]);
                if (!$i || (int)$i['plan_id'] !== (int)$p['id'] || (int)$i['persona_id'] !== (int)$d['persona_id'] || $i['estado'] !== 'Pendiente') {
                    throw new ConflictoSolicitud('Invitación o identidad no válida.', 409);
                }
                if ($ahora >= new DateTimeImmutable($i['vence'], new DateTimeZone('America/Lima'))) {
                    throw new ConflictoSolicitud('La invitación está vencida.', 409);
                }
                $persona = (int)$d['persona_id'];
                // La persona es el recurso común si recibe invitaciones de distintos planes.
                $existe = $r->fila('SELECT id FROM persona WHERE id = ? FOR UPDATE', [$persona]);
                if (!$existe || isset($personas[$persona]) || $r->fila('SELECT id FROM membresia WHERE persona_id = ? FOR UPDATE', [$persona])) {
                    throw new ConflictoSolicitud('La persona ya tiene una membresía activa o está repetida.', 409);
                }
                $personas[$persona] = true;
            }
            foreach ($detalle as $d) {
                $r->escribir("INSERT INTO membresia (plan_id, persona_id, rol) VALUES (?, ?, 'Miembro')", [$p['id'], $d['persona_id']]);
                $r->escribir("UPDATE invitacion SET estado = 'Usada' WHERE id = ?", [$d['invitacion_id']]);
            }
            $total += count($detalle);
            $nueva = $version + 1;
            $libres = $limite - $total;
            $resultado = $libres === 0 ? 'Plan completo' : 'Con cupo';
            $r->escribir("INSERT INTO solicitud_version (solicitud_id, version, cuenta_id, fecha, estado, motivo) VALUES (?, ?, ?, ?, 'Confirmado', NULL)", [$id, $nueva, $cuenta['id'], $fecha]);
            foreach ($detalle as $d) {
                $r->escribir('INSERT INTO detalle_solicitud (solicitud_id, version, invitacion_id, persona_id) VALUES (?, ?, ?, ?)', [$id, $nueva, $d['invitacion_id'], $d['persona_id']]);
            }
            $r->escribir("UPDATE solicitud SET version = ?, estado = 'Confirmado' WHERE id = ?", [$nueva, $id]);
            $r->escribir('INSERT INTO confirmacion (solicitud_id, version, version_origen, cuenta_id, clave, datos_hash, fecha, integrantes, disponibles, resultado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$id, $nueva, $version, $cuenta['id'], $clave, $hash, $fecha, $total, $libres, $resultado]);
            $comprobante = $r->ultimoId();
            $r->escribir("INSERT INTO movimiento (solicitud_id, version, cuenta_id, accion, fecha, motivo) VALUES (?, ?, ?, 'Confirmacion', ?, NULL)", [$id, $nueva, $cuenta['id'], $fecha]);
            $r->confirmar();
            return $comprobante;
        } catch (Throwable $ex) {
            $r->revertir();
            throw $ex;
        }
    }
}

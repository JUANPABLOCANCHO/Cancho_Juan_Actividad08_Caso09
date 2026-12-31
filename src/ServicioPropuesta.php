<?php
require_once __DIR__ . '/ServicioConfirmacion.php';

final class DetalleVersion
{
    public function __construct(public readonly int $invitacion, public readonly int $persona) {}
}

final class VersionPropuesta
{
    private array $detalles = [];
    public function agregar(int $invitacion, int $persona): void
    {
        $this->detalles[] = new DetalleVersion($invitacion, $persona);
    }
    public function guardar(RepositorioConfirmacion $repo, int $solicitud, int $version): void
    {
        foreach ($this->detalles as $d) {
            $repo->escribir('INSERT INTO detalle_solicitud (solicitud_id,version,invitacion_id,persona_id) VALUES (?,?,?,?)', [$solicitud,$version,$d->invitacion,$d->persona]);
        }
    }
}

final class ServicioPropuesta
{
    public function __construct(private RepositorioConfirmacion $repo, private Reloj $reloj) {}

    public function ejecutar(array $cuenta, string $accion, int $id, int $version, int $planId, int $invitacion, string $motivo): int
    {
        if (!in_array($accion, ['registrar','devolver','reenviar'], true)) throw new ConflictoSolicitud('Operación inválida.',400);
        if ($cuenta['rol'] !== ($accion === 'devolver' ? 'supervisor' : 'operador')) throw new ConflictoSolicitud('No tiene permiso para esta operación.',403);
        if ($accion === 'devolver' && (trim($motivo) === '' || strlen($motivo) > 255)) throw new ConflictoSolicitud('Escriba un motivo de hasta 255 bytes.',400);
        $r = $this->repo;
        $r->iniciar();
        try {
            $s = null;
            if ($accion !== 'registrar') {
                $s = $r->fila('SELECT * FROM solicitud WHERE id=? FOR UPDATE',[$id]);
                if (!$s) throw new ConflictoSolicitud('Solicitud no encontrada.',404);
                $planId = (int)$s['plan_id'];
            }
            $p = $r->fila('SELECT * FROM plan WHERE id=? FOR UPDATE',[$planId]);
            if (!$p || (int)$p['sede_id'] !== (int)$cuenta['sede_id']) throw new ConflictoSolicitud('No tiene acceso a esta sede.',403);
            if ($s) {
                $esAutor = (int)$s['autor_id'] === (int)$cuenta['id'];
                if (($accion === 'devolver' && $esAutor) || ($accion === 'reenviar' && !$esAutor)) throw new ConflictoSolicitud('No tiene permiso sobre esta solicitud.',403);
                if ((int)$s['version'] !== $version || $s['estado'] !== ($accion === 'devolver' ? 'En revision' : 'Por corregir')) throw new ConflictoSolicitud('Versión antigua o estado no disponible.',409);
            }
            $detalle = new VersionPropuesta();
            if ($accion === 'devolver') {
                $filas = $r->filas('SELECT invitacion_id,persona_id FROM detalle_solicitud WHERE solicitud_id=? AND version=? ORDER BY id FOR UPDATE',[$id,$version]);
                if (!$filas) throw new ConflictoSolicitud('La propuesta no tiene detalle.',409);
                foreach ($filas as $d) $detalle->agregar((int)$d['invitacion_id'],(int)$d['persona_id']);
            } else {
                $i = $r->fila('SELECT * FROM invitacion WHERE id=? FOR UPDATE',[$invitacion]);
                if (!$i || (int)$i['plan_id'] !== $planId || $i['estado'] !== 'Pendiente') throw new ConflictoSolicitud('Seleccione una invitación pendiente del plan.',409);
                $detalle->agregar((int)$i['id'],(int)$i['persona_id']);
            }
            $fecha = $this->reloj->ahora()->format('Y-m-d H:i:s');
            $estado = $accion === 'devolver' ? 'Por corregir' : 'En revision';
            $motivo = $accion === 'devolver' ? trim($motivo) : null;
            if ($accion === 'registrar') {
                $r->escribir("INSERT INTO solicitud (plan_id,autor_id,version,estado) VALUES (?,?,1,'En revision')",[$planId,$cuenta['id']]);
                $id = $r->ultimoId();
                $nueva = 1;
            } else {
                $nueva = $version + 1;
            }
            $r->escribir('INSERT INTO solicitud_version (solicitud_id,version,cuenta_id,fecha,estado,motivo) VALUES (?,?,?,?,?,?)',[$id,$nueva,$cuenta['id'],$fecha,$estado,$motivo]);
            $detalle->guardar($r,$id,$nueva);
            if ($accion !== 'registrar') $r->escribir('UPDATE solicitud SET version=?,estado=? WHERE id=?',[$nueva,$estado,$id]);
            $nombre = ['registrar'=>'Envio','devolver'=>'Devolucion','reenviar'=>'Reenvio'][$accion];
            $r->escribir('INSERT INTO movimiento (solicitud_id,version,cuenta_id,accion,fecha,motivo) VALUES (?,?,?,?,?,?)',[$id,$nueva,$cuenta['id'],$nombre,$fecha,$motivo]);
            $r->confirmar();
            return $id;
        } catch (Throwable $e) {
            $r->revertir();
            throw $e;
        }
    }
}

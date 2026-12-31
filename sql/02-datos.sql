USE spotify_caso09;
-- Solo para una base nueva y vacia. No ejecutar sobre una entrega ya probada.
START TRANSACTION;
INSERT INTO sede(id,nombre) VALUES (1,'Centro'),(2,'Sur');
INSERT INTO persona(id,nombre) VALUES (1,'Titular'),(2,'Miembro 1'),(3,'Miembro 2'),(4,'Ana'),(5,'Leo');
INSERT INTO plan(id,codigo,sede_id,limite) VALUES (1,'F1',1,4);
INSERT INTO membresia(plan_id,persona_id,rol) VALUES (1,1,'Titular'),(1,2,'Miembro'),(1,3,'Miembro');
INSERT INTO invitacion(id,codigo,plan_id,persona_id,vence,estado) VALUES (1,'I1',1,4,'2026-12-30 18:00:00','Pendiente'),(2,'I2',1,5,'2026-12-30 18:00:00','Pendiente');
SET @clave = '$2y$12$dxTXbqMqe3z1R4YFUx134uasNliTBj12KvddMomdMDMszEECW9QDy';
INSERT INTO cuenta(id,usuario,clave_hash,sede_id,rol) VALUES (1,'operador_centro',@clave,1,'operador'),(2,'supervisor_centro',@clave,1,'supervisor'),(3,'auditoria_centro',@clave,1,'auditoria'),(4,'operador_sur',@clave,2,'operador'),(5,'supervisor_sur',@clave,2,'supervisor'),(6,'auditoria_sur',@clave,2,'auditoria'),(7,'supervisor_centro2',@clave,1,'supervisor');
INSERT INTO solicitud(id,plan_id,autor_id,version,estado) VALUES (101,1,1,1,'En revision');
INSERT INTO solicitud_version(solicitud_id,version,cuenta_id,fecha,estado,motivo) VALUES (101,1,1,'2026-12-30 17:59:00','En revision',NULL);
INSERT INTO detalle_solicitud(solicitud_id,version,invitacion_id,persona_id) VALUES (101,1,1,4);
INSERT INTO movimiento(solicitud_id,version,cuenta_id,accion,fecha,motivo) VALUES (101,1,1,'Envio','2026-12-30 17:59:00',NULL);
COMMIT;

DROP PROCEDURE IF EXISTS resumen_local;
DELIMITER $$
CREATE PROCEDURE resumen_local(IN p_cuenta INT, IN p_sede INT, IN p_desde DATE, IN p_hasta DATE)
READS SQL DATA
SQL SECURITY INVOKER
BEGIN
    SELECT se.nombre AS sede, DATE(c.fecha) AS fecha, s.id AS solicitud,
           p.codigo AS plan, c.integrantes, c.disponibles, c.resultado
    FROM confirmacion c
    JOIN solicitud s ON s.id = c.solicitud_id
    JOIN plan p ON p.id = s.plan_id
    JOIN sede se ON se.id = p.sede_id
    WHERE p.sede_id = p_sede
      AND c.fecha >= p_desde AND c.fecha < DATE_ADD(p_hasta, INTERVAL 1 DAY)
      AND EXISTS (SELECT 1 FROM cuenta a WHERE a.id = p_cuenta
                  AND a.rol = 'auditoria' AND a.sede_id = p.sede_id)
    ORDER BY c.fecha, s.id;
END$$
DELIMITER ;

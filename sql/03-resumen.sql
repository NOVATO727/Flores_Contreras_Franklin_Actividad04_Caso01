DELIMITER //
CREATE PROCEDURE resumen_subasta(IN p_actor INT UNSIGNED, IN p_sede INT UNSIGNED, IN p_estado VARCHAR(12))
READS SQL DATA
SQL SECURITY INVOKER
BEGIN
    SELECT s.id AS sede_id, s.nombre AS sede, e.estado, COUNT(l.id) AS lotes,
           COALESCE(SUM(CASE WHEN l.estado = 'Adjudicado' THEN o.importe_centimos ELSE 0 END),0)
               AS vigente_centimos
    FROM sedes s
    JOIN alcances a ON a.sede_id=s.id AND a.cuenta_id=p_actor AND a.rol='auditoria'
    CROSS JOIN (
        SELECT 'Abierto' AS estado UNION ALL SELECT 'Adjudicado'
        UNION ALL SELECT 'Desierto' UNION ALL SELECT 'Anulado'
    ) e
    LEFT JOIN lotes l ON l.sede_id=s.id AND l.estado=e.estado
    LEFT JOIN adjudicaciones ad ON ad.lote_id=l.id
    LEFT JOIN ofertas o ON o.lote_id=l.id AND o.id=ad.oferta_ganadora_id
    WHERE (p_sede IS NULL OR s.id=p_sede) AND (p_estado IS NULL OR e.estado=p_estado)
    GROUP BY s.id,s.nombre,e.estado
    ORDER BY s.nombre, FIELD(e.estado,'Abierto','Adjudicado','Desierto','Anulado');
END//
DELIMITER ;

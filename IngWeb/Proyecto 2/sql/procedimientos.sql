-- ============================================================
-- MiPedido · Procedimientos almacenados (solo local)
-- Importar después de schema.sql, con la base de datos seleccionada.
-- InfinityFree los prohíbe (#1370): ahí no se importa y la app usa SQL directo.
-- ============================================================

DROP PROCEDURE IF EXISTS sp_reporte_ventas;

DELIMITER //

-- Reporte de ventas por sección en un rango de fechas (excluye pedidos cancelados).
CREATE PROCEDURE sp_reporte_ventas(
  IN p_desde DATE,
  IN p_hasta DATE
)
BEGIN
  SELECT s.nombre AS seccion,
         COUNT(f.id_factura) AS facturas,
         COALESCE(SUM(f.total), 0) AS total
    FROM facturas f
    INNER JOIN pedidos p ON p.id_pedido = f.id_pedido
    INNER JOIN secciones s ON s.id_seccion = p.id_seccion
   WHERE p.estado <> 'cancelado'
     AND DATE(f.fecha_hora) BETWEEN p_desde AND p_hasta
   GROUP BY s.id_seccion, s.nombre
   ORDER BY total DESC;
END//

DELIMITER ;

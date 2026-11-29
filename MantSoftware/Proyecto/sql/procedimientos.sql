-- ============================================================
-- MiPedido · Procedimientos almacenados
-- Importar después de schema.sql, con la base de datos seleccionada.
-- ============================================================

DROP PROCEDURE IF EXISTS sp_cobrar_pedido;
DROP PROCEDURE IF EXISTS sp_reporte_ventas;

DELIMITER //

-- Cobra un pedido: valida que no esté cobrado, actualiza su estado
-- y genera la factura. Devuelve el id de la factura creada.
CREATE PROCEDURE sp_cobrar_pedido(
  IN p_id_pedido INT UNSIGNED,
  IN p_metodo_pago VARCHAR(20),
  OUT p_id_factura INT UNSIGNED
)
BEGIN
  DECLARE v_total DECIMAL(10, 2);
  DECLARE v_cobrado TINYINT(1);

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  SELECT total, cobrado
    INTO v_total, v_cobrado
    FROM pedidos
   WHERE id_pedido = p_id_pedido
   FOR UPDATE;

  IF v_total IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El pedido no existe.';
  END IF;

  IF v_cobrado = 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El pedido ya fue cobrado.';
  END IF;

  UPDATE pedidos
     SET cobrado = 1,
         metodo_pago = p_metodo_pago,
         estado = 'entregado'
   WHERE id_pedido = p_id_pedido;

  INSERT INTO facturas (id_pedido, total, metodo_pago)
  VALUES (p_id_pedido, v_total, p_metodo_pago);

  SET p_id_factura = LAST_INSERT_ID();
  COMMIT;
END//

-- Reporte de ventas por sección en un rango de fechas.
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
   WHERE DATE(f.fecha_hora) BETWEEN p_desde AND p_hasta
   GROUP BY s.id_seccion, s.nombre
   ORDER BY total DESC;
END//

DELIMITER ;

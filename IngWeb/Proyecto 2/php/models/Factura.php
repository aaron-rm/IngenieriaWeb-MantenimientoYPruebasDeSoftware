<?php
/**
 * Factura.php — Modelo (capa de datos, PDO). Tablas facturas y pedidos: cobro de pedidos y consulta de facturas.
 * Funciones planas; cargado por includes/datos.php.
 */

/**
 * Genera de forma atomica la factura de un pedido y lo marca cobrado/entregado.
 * Conserva $total y $idSeccion por compatibilidad, pero usa pedidos.total de BD.
 *
 * @param int $idPedido ID del pedido a cobrar.
 * @param float $total Sin uso interno (el monto se lee de pedidos.total).
 * @param mixed $metodo Metodo de pago ('efectivo', 'yappy' o 'tarjeta').
 * @param int $idSeccion Sin uso interno (conservado por compatibilidad).
 * @param bool $exigirListo Si es true, exige que el pedido este en estado 'listo'.
 * @return int ID autogenerado de la factura creada.
 * @throws Exception Si el metodo de pago es invalido.
 * @throws RuntimeException Si el pedido no existe, ya fue cobrado, esta cancelado o no esta listo.
 * @throws PDOException Si ocurre un error SQL durante la transaccion.
 */
function crearFactura(int $idPedido, float $total, $metodo, int $idSeccion, bool $exigirListo = false): int
{
    validarMetodoPago($metodo);

    $pdo = db();
    $pdo->beginTransaction();

    try {
        // Bloqueamos la fila del pedido para evitar un doble cobro concurrente
        $stmtPed = $pdo->prepare(
            'SELECT id_pedido, total, cobrado, estado FROM pedidos WHERE id_pedido = ? FOR UPDATE'
        );
        $stmtPed->execute([$idPedido]);
        $pedido = $stmtPed->fetch();
        if (!$pedido) {
            throw new RuntimeException('El pedido no existe.');
        }
        if ((int) $pedido['cobrado'] === 1) {
            throw new RuntimeException('El pedido ya fue cobrado.');
        }
        if ($pedido['estado'] === 'cancelado') {
            throw new RuntimeException('No se puede cobrar un pedido cancelado.');
        }
        if ($exigirListo && $pedido['estado'] !== 'listo') {
            throw new RuntimeException('Solo se pueden cobrar pedidos en estado listo.');
        }

        $stmtIns = $pdo->prepare(
            'INSERT INTO facturas (id_pedido, total, metodo_pago, fecha_hora) VALUES (?, ?, ?, ?)'
        );
        $stmtIns->execute([$idPedido, (float) $pedido['total'], $metodo, date('Y-m-d H:i:s')]);
        $idFactura = (int) $pdo->lastInsertId();

        $stmtUpd = $pdo->prepare(
            "UPDATE pedidos SET cobrado = 1, estado = 'entregado', metodo_pago = ? WHERE id_pedido = ?"
        );
        $stmtUpd->execute([$metodo, $idPedido]);

        $pdo->commit();
        return $idFactura;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Obtiene las facturas emitidas hoy (no canceladas), con filtros opcionales.
 *
 * @param string|null $metodo Filtro de metodo ('efectivo', 'yappy', 'tarjeta') o null.
 * @param string|null $origen Filtro de origen ('mesa', 'rapido', 'mostrador') o null.
 * @return array<int, array<string, mixed>> Lista de facturas del dia.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function facturasDeHoy(?string $metodo = null, ?string $origen = null): array
{
    // Rango calculado en PHP para respetar la zona horaria de config.php frente a MySQL
    $inicio = date('Y-m-d 00:00:00');
    $fin    = date('Y-m-d 00:00:00', strtotime('+1 day'));

    $sql = "SELECT f.id_factura, f.total, f.metodo_pago, f.fecha_hora,
                   CASE WHEN p.origen = 'mostrador' THEN 'rapido' ELSE p.origen END AS origen,
                   p.id_mesa, p.comensal
              FROM facturas f
              INNER JOIN pedidos p ON p.id_pedido = f.id_pedido
             WHERE p.estado <> 'cancelado'
               AND f.fecha_hora >= ?
               AND f.fecha_hora < ?";
    $params = [$inicio, $fin];

    // Filtros invalidos se ignoran sin lanzar excepcion para tolerar querystrings sucios
    if ($metodo !== null && in_array($metodo, ['efectivo', 'yappy', 'tarjeta'], true)) {
        $sql .= ' AND f.metodo_pago = ?';
        $params[] = $metodo;
    }
    if ($origen !== null && in_array($origen, ['mesa', 'rapido', 'mostrador'], true)) {
        $sql .= ' AND p.origen = ?';
        $params[] = origenParaDb($origen);
    }

    $sql .= ' ORDER BY f.fecha_hora DESC, f.id_factura DESC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Consulta una factura por su ID con el origen, mesa y comensal del pedido.
 *
 * @param int $idFactura ID de la factura.
 * @return array<string, mixed>|null Datos de la factura o null si no existe.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function facturaPorId(int $idFactura): ?array
{
    $stmt = db()->prepare(
        "SELECT f.id_factura, f.total, f.metodo_pago, f.fecha_hora,
                p.id_pedido,
                CASE WHEN p.origen = 'mostrador' THEN 'rapido' ELSE p.origen END AS origen,
                p.id_mesa, p.comensal
           FROM facturas f
           INNER JOIN pedidos p ON p.id_pedido = f.id_pedido
          WHERE f.id_factura = ?
          LIMIT 1"
    );
    $stmt->execute([$idFactura]);
    return $stmt->fetch() ?: null;
}

<?php
/**
 * Pedido.php — Modelo (capa de datos, PDO). Tablas pedidos y pedido_detalle: comandas, estados, cocina y detalle.
 * Funciones planas; cargado por includes/datos.php.
 */

/**
 * Devuelve la lista oficial de estados validos para un pedido.
 *
 * @return array<int, string> Estados permitidos en la tabla pedidos.
 */
function _estadosPedido(): array
{
    return ['pendiente', 'en_preparacion', 'listo', 'entregado', 'cancelado'];
}

/**
 * Ejecuta una consulta estandar sobre pedidos convirtiendo 'mostrador' a 'rapido'.
 *
 * @param string $where Clausula WHERE parametrizada.
 * @param array<int, mixed> $params Valores para los marcadores ?.
 * @param string $sufijo Clausula ORDER BY / LIMIT opcional.
 * @return array<int, array<string, mixed>> Filas de pedidos encontradas.
 */
function _consultarPedidos(
    string $where,
    array $params = [],
    string $sufijo = 'ORDER BY fecha_hora ASC, id_pedido ASC'
): array {
    // El esquema usa 'mostrador' en el ENUM, pero la UI y API esperan 'rapido'
    $stmt = db()->prepare(
        "SELECT id_pedido, id_pedido AS numero_pedido,
                CASE WHEN origen = 'mostrador' THEN 'rapido' ELSE origen END AS origen,
                id_mesa, comensal, id_usuario, id_seccion, estado, nota,
                metodo_pago, total, cobrado, fecha_hora
           FROM pedidos
          WHERE $where
          $sufijo"
    );
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Crea un pedido con su detalle y descuenta el stock dentro de una transaccion PDO.
 * Calcula el total desde los precios activos en BD y bloquea las filas con FOR UPDATE.
 *
 * @param array<string, mixed> $c Cabecera: origen, id_mesa, comensal, id_usuario, id_seccion, estado, nota, metodo_pago, cobrado.
 * @param array<int|string, int|string> $carrito Mapa [idProducto => cantidad].
 * @return int ID autogenerado del nuevo pedido.
 * @throws Exception Si usuario, estado, origen o metodo de pago son invalidos.
 * @throws RuntimeException Si no hay productos validos, alguno no esta activo o falta stock.
 * @throws PDOException Si ocurre un error SQL durante la transaccion.
 */
function crearPedido(array $c, array $carrito): int
{
    $origenDb  = origenParaDb((string) ($c['origen'] ?? ''));
    $idMesa    = isset($c['id_mesa']) ? (int) $c['id_mesa'] : null;
    $comensal  = $c['comensal'] ?? null;
    $idUsuario = isset($c['id_usuario']) ? (int) $c['id_usuario'] : (int) ($_SESSION['idUsuario'] ?? 0);
    $idSeccion = (int) ($c['id_seccion'] ?? 1);
    $estado    = $c['estado'] ?? 'pendiente';
    $notaLimpia = trim((string) ($c['nota'] ?? ''));
    $nota      = $notaLimpia !== '' ? $notaLimpia : null;
    $metodo    = $c['metodo_pago'] ?? null;
    $cobrado   = !empty($c['cobrado']) ? 1 : 0;

    if ($idUsuario <= 0) {
        throw new Exception('Usuario no valido para crear el pedido.');
    }
    if (!in_array($estado, _estadosPedido(), true)) {
        throw new Exception('Estado de pedido invalido.');
    }
    if ($metodo !== null) {
        validarMetodoPago($metodo);
    }

    $cantidades = _normalizarCarrito($carrito);
    if (empty($cantidades)) {
        throw new RuntimeException('El pedido no tiene productos validos.');
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $ids = array_keys($cantidades);
        // Ordenamos por ID para adquirir los bloqueos siempre igual y evitar deadlocks
        sort($ids, SORT_NUMERIC);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmtProd     = $pdo->prepare(
            "SELECT id_producto, nombre, precio, stock
               FROM productos
              WHERE id_producto IN ($placeholders) AND activo = 1
              ORDER BY id_producto ASC
              FOR UPDATE"
        );
        $stmtProd->execute($ids);

        $precios = [];
        $nombres = [];
        $total   = 0.0;
        while ($row = $stmtProd->fetch()) {
            $idP        = (int) $row['id_producto'];
            $cantPedida = $cantidades[$idP];
            if ((int) $row['stock'] < $cantPedida) {
                throw new RuntimeException('Stock insuficiente para ' . $row['nombre'] . '.');
            }
            $precio        = (float) $row['precio'];
            $precios[$idP] = $precio;
            $nombres[$idP] = (string) $row['nombre'];
            $total        += $precio * $cantPedida;
        }
        $total = round($total, 2);

        // Un plato desactivado o inexistente no debe omitirse en silencio
        if (count($precios) !== count($cantidades)) {
            throw new RuntimeException('Algun producto del pedido ya no esta disponible.');
        }

        $stmtPed = $pdo->prepare(
            'INSERT INTO pedidos
                (origen, id_mesa, comensal, id_usuario, id_seccion, estado, nota, metodo_pago, total, cobrado, fecha_hora)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmtPed->execute([
            $origenDb,
            $idMesa,
            $comensal,
            $idUsuario,
            $idSeccion,
            $estado,
            $nota,
            $metodo,
            $total,
            $cobrado,
            date('Y-m-d H:i:s'),
        ]);
        $idPedido = (int) $pdo->lastInsertId();

        $stmtDet = $pdo->prepare(
            'INSERT INTO pedido_detalle (id_pedido, id_producto, cantidad, precio, preparado)
             VALUES (?, ?, ?, ?, 0)'
        );
        $stmtStock = $pdo->prepare(
            'UPDATE productos
                SET stock = stock - ?
              WHERE id_producto = ? AND stock >= ?'
        );
        foreach ($cantidades as $idProd => $cant) {
            $stmtDet->execute([$idPedido, $idProd, $cant, $precios[$idProd]]);
            $stmtStock->execute([$cant, $idProd, $cant]);
            if ($stmtStock->rowCount() === 0) {
                throw new RuntimeException('Stock insuficiente para ' . $nombres[$idProd] . '.');
            }
        }

        $pdo->commit();
        return $idPedido;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Busca un pedido por su ID.
 *
 * @param int $idPedido ID del pedido.
 * @return array<string, mixed>|null Datos del pedido o null si no existe.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function pedidoPorId(int $idPedido): ?array
{
    $filas = _consultarPedidos('id_pedido = ?', [$idPedido], 'LIMIT 1');
    return $filas[0] ?? null;
}

/**
 * Lista pedidos cuyos estados coincidan con los indicados, del mas antiguo al mas nuevo.
 *
 * @param array<int, string> $estados Lista de estados a consultar.
 * @return array<int, array<string, mixed>> Pedidos coincidentes.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function pedidosPorEstado(array $estados): array
{
    $validos = array_values(array_intersect($estados, _estadosPedido()));
    if (empty($validos)) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($validos), '?'));
    return _consultarPedidos("estado IN ($placeholders)", $validos);
}

/**
 * Obtiene pedidos marcados como 'listo' en cocina pendientes de cobro para una seccion.
 *
 * @param int $idSeccion ID de la seccion.
 * @return array<int, array<string, mixed>> Pedidos listos sin cobrar.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function pedidosListosSinCobrar(int $idSeccion): array
{
    return _consultarPedidos("estado = 'listo' AND cobrado = 0 AND id_seccion = ?", [$idSeccion]);
}

/**
 * Actualiza columnas permitidas de un pedido existente mediante lista blanca.
 *
 * @param int $idPedido ID del pedido a modificar.
 * @param array<string, mixed> $campos Mapa [columna => valor] dentro de la lista blanca.
 * @return void
 * @throws Exception Si algun campo, estado, metodo de pago u origen no es valido.
 * @throws PDOException Si falla la actualizacion en MySQL.
 */
function actualizarPedido(int $idPedido, array $campos): void
{
    if (empty($campos)) {
        return;
    }

    // Lista blanca de columnas para evitar inyeccion SQL al construir el SET dinamico
    $permitidos = [
        'origen', 'id_mesa', 'comensal', 'id_usuario', 'id_seccion',
        'estado', 'nota', 'metodo_pago', 'total', 'cobrado',
    ];

    $sets   = [];
    $params = [];

    foreach ($campos as $clave => $valor) {
        if (!in_array($clave, $permitidos, true)) {
            throw new Exception('Campo de pedido no permitido.');
        }
        if ($clave === 'estado' && !in_array($valor, _estadosPedido(), true)) {
            throw new Exception('Estado de pedido invalido.');
        }
        if ($clave === 'metodo_pago' && $valor !== null) {
            validarMetodoPago($valor);
        }
        if ($clave === 'origen') {
            $valor = origenParaDb((string) $valor);
        }
        if ($clave === 'cobrado') {
            $valor = $valor ? 1 : 0;
        }

        $sets[]   = "$clave = ?";
        $params[] = $valor;
    }

    $params[] = $idPedido;
    $stmt     = db()->prepare('UPDATE pedidos SET ' . implode(', ', $sets) . ' WHERE id_pedido = ?');
    $stmt->execute($params);
}

/**
 * Cambia el estado de un pedido desde cocina ('en_preparacion' o 'listo').
 * Solo afecta a pedidos no cobrados y no cancelados.
 *
 * @param int $idPedido ID del pedido.
 * @param string $estado Nuevo estado ('en_preparacion' o 'listo').
 * @return bool True si se actualizo al menos una fila.
 * @throws RuntimeException Si el estado no esta permitido para cocina.
 * @throws PDOException Si falla la actualizacion en MySQL.
 */
function actualizarEstadoCocina(int $idPedido, string $estado): bool
{
    if (!in_array($estado, ['en_preparacion', 'listo'], true)) {
        throw new RuntimeException('Estado de cocina no permitido.');
    }

    $stmt = db()->prepare(
        "UPDATE pedidos
            SET estado = ?
          WHERE id_pedido = ?
            AND cobrado = 0
            AND estado <> 'cancelado'"
    );
    $stmt->execute([$estado, $idPedido]);
    return $stmt->rowCount() > 0;
}

/**
 * Obtiene los platos de un pedido con su nombre y precio unitario.
 *
 * @param int $idPedido ID del pedido.
 * @return array<int, array<string, mixed>> Lineas de detalle del pedido.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function detallesDePedido(int $idPedido): array
{
    $stmt = db()->prepare(
        'SELECT d.id_detalle, d.cantidad, d.preparado, NULL AS nota,
                p.nombre, d.precio
           FROM pedido_detalle d
           INNER JOIN productos p ON p.id_producto = d.id_producto
          WHERE d.id_pedido = ?
          ORDER BY d.id_detalle ASC'
    );
    $stmt->execute([$idPedido]);
    return $stmt->fetchAll();
}

/**
 * Alterna el indicador preparado de una linea de pedido.
 *
 * @param int $idDetalle ID de la linea en pedido_detalle.
 * @return void
 * @throws PDOException Si falla la actualizacion en MySQL.
 */
function alternarPreparado(int $idDetalle): void
{
    $stmt = db()->prepare(
        'UPDATE pedido_detalle
            SET preparado = CASE WHEN preparado = 1 THEN 0 ELSE 1 END
          WHERE id_detalle = ?'
    );
    $stmt->execute([$idDetalle]);
}

/**
 * Marca todas las lineas de un pedido como preparadas.
 *
 * @param int $idPedido ID del pedido.
 * @return void
 * @throws PDOException Si falla la actualizacion en MySQL.
 */
function marcarTodoPreparado(int $idPedido): void
{
    $stmt = db()->prepare('UPDATE pedido_detalle SET preparado = 1 WHERE id_pedido = ?');
    $stmt->execute([$idPedido]);
}

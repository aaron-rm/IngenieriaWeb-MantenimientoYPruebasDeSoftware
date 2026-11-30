<?php
/**
 * datos.php — Capa de acceso a datos con MySQL (PDO)
 *
 * Se incluye con require_once __DIR__ . '/includes/datos.php'
 * (o '../includes/datos.php' dentro de php/pages/).
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

/**
 * Equipo de desarrollo que se muestra en "Sobre Nosotros".
 * Las fotos son las de la carpeta img/.
 */
function listarEquipo(): array
{
    $stmt = db()->query(
        'SELECT id_integrante, nombre, cedula, carrera, rol, resumen, foto
           FROM equipo
          ORDER BY id_integrante ASC'
    );
    return $stmt->fetchAll();
}

/** Metodos de pago validos. */
function validarMetodoPago($metodo): void
{
    if (!in_array($metodo, ['efectivo', 'yappy', 'tarjeta'], true)) {
        throw new Exception('Metodo de pago invalido.');
    }
}

/*
 * Usuarios / login
 */

/** Devuelve el usuario si email/password coinciden (y esta activo), o null. */
function autenticarUsuario(string $email, string $password): ?array
{
    $email = trim($email);
    if ($email === '') {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT u.id_usuario, u.nombre, u.cedula, u.carrera, u.email,
                u.password_hash, u.rol, u.id_seccion, u.activo,
                s.nombre AS seccion_nombre
           FROM usuarios u
           LEFT JOIN secciones s ON s.id_seccion = u.id_seccion
          WHERE u.email = ? AND u.activo = 1
          LIMIT 1'
    );
    $stmt->execute([$email]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($password, $row['password_hash'])) {
        return null;
    }

    unset($row['password_hash']);
    return $row;
}

/*
 * Secciones, categorias y asignacion de usuarios
 */

function listarSecciones(): array
{
    $stmt = db()->query(
        'SELECT id_seccion, nombre, estado
           FROM secciones
          ORDER BY id_seccion ASC'
    );
    return $stmt->fetchAll();
}

function crearSeccion(string $nombre): int
{
    $nombre = trim($nombre);
    if ($nombre === '') {
        throw new Exception('El nombre de la seccion no puede estar vacio.');
    }

    try {
        $pdo  = db();
        $stmt = $pdo->prepare('INSERT INTO secciones (nombre, estado) VALUES (?, ?)');
        $stmt->execute([$nombre, 'activa']);
        return (int) $pdo->lastInsertId();
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            throw new Exception('Ya existe una seccion con ese nombre.');
        }
        throw $e;
    }
}

function categoriasDeSeccion(int $idSeccion): array
{
    $stmt = db()->prepare(
        'SELECT id_categoria, nombre, id_seccion
           FROM categorias
          WHERE id_seccion = ?
          ORDER BY id_categoria ASC'
    );
    $stmt->execute([$idSeccion]);
    return $stmt->fetchAll();
}

/** Todas las categorias; las de la seccion indicada van primero. */
function categoriasOrdenadas(int $idSeccionPrimero): array
{
    $stmt = db()->prepare(
        'SELECT id_categoria, nombre, id_seccion
           FROM categorias
          ORDER BY (id_seccion = ?) DESC, id_categoria ASC'
    );
    $stmt->execute([$idSeccionPrimero]);
    return $stmt->fetchAll();
}

function crearCategoria(string $nombre, int $idSeccion): int
{
    $nombre = trim($nombre);
    if ($nombre === '') {
        throw new Exception('El nombre de la categoria no puede estar vacio.');
    }

    $pdo  = db();
    $chk  = $pdo->prepare('SELECT 1 FROM secciones WHERE id_seccion = ? LIMIT 1');
    $chk->execute([$idSeccion]);
    if (!$chk->fetchColumn()) {
        throw new Exception('La seccion indicada no existe.');
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO categorias (nombre, id_seccion) VALUES (?, ?)');
        $stmt->execute([$nombre, $idSeccion]);
        return (int) $pdo->lastInsertId();
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            throw new Exception('Ya existe esa categoria en la seccion.');
        }
        throw $e;
    }
}

function eliminarCategoria(int $idCategoria): void
{
    $pdo = db();
    $chk = $pdo->prepare('SELECT COUNT(*) FROM subcategorias WHERE id_categoria = ?');
    $chk->execute([$idCategoria]);
    if ((int) $chk->fetchColumn() > 0) {
        throw new Exception('No se puede eliminar una categoria que tiene subcategorias.');
    }

    $stmt = $pdo->prepare('DELETE FROM categorias WHERE id_categoria = ?');
    $stmt->execute([$idCategoria]);
}

function usuariosDeSeccion(int $idSeccion): array
{
    $stmt = db()->prepare(
        'SELECT id_usuario, nombre, cedula, carrera, email, rol, id_seccion, activo
           FROM usuarios
          WHERE activo = 1 AND id_seccion = ?
          ORDER BY id_usuario ASC'
    );
    $stmt->execute([$idSeccion]);
    return $stmt->fetchAll();
}

/** Cashiers activos que NO estan asignados a la seccion indicada. */
function cashiersFueraDeSeccion(int $idSeccion): array
{
    $stmt = db()->prepare(
        "SELECT id_usuario, nombre, cedula, carrera, email, rol, id_seccion, activo
           FROM usuarios
          WHERE activo = 1
            AND rol = 'cashier'
            AND (id_seccion IS NULL OR id_seccion <> ?)
          ORDER BY id_usuario ASC"
    );
    $stmt->execute([$idSeccion]);
    return $stmt->fetchAll();
}

function asignarSeccion(int $idUsuario, ?int $idSeccion): void
{
    $pdo = db();

    if ($idSeccion !== null) {
        $chk = $pdo->prepare('SELECT 1 FROM secciones WHERE id_seccion = ? LIMIT 1');
        $chk->execute([$idSeccion]);
        if (!$chk->fetchColumn()) {
            throw new RuntimeException('Seccion no valida.');
        }
    }

    // Solo se permite asignar o quitar seccion a usuarios con rol cashier
    $stmt = $pdo->prepare("UPDATE usuarios SET id_seccion = ? WHERE id_usuario = ? AND rol = 'cashier'");
    $stmt->execute([$idSeccion, $idUsuario]);
}

/*
 * Productos
 */

function productoPorId(int $idProducto): ?array
{
    $stmt = db()->prepare(
        'SELECT id_producto, nombre, precio, id_subcategoria, emoji, mas_vendido, activo
           FROM productos
          WHERE id_producto = ?
          LIMIT 1'
    );
    $stmt->execute([$idProducto]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function productosMasVendidos(): array
{
    $stmt = db()->query(
        'SELECT id_producto, nombre, precio, id_subcategoria, emoji, mas_vendido, activo
           FROM productos
          WHERE mas_vendido = 1 AND activo = 1
          ORDER BY id_producto ASC'
    );
    return $stmt->fetchAll();
}

/** Productos activos, filtrados por categoria y/o texto, ordenados por nombre. */
function buscarProductos(?int $idCategoria = null, ?string $texto = null): array
{
    $sql = 'SELECT p.id_producto, p.nombre, p.precio, p.emoji, sc.nombre AS subcat
              FROM productos p
              INNER JOIN subcategorias sc ON sc.id_subcategoria = p.id_subcategoria
             WHERE p.activo = 1';
    $params = [];

    if ($idCategoria !== null) {
        $sql .= ' AND sc.id_categoria = ?';
        $params[] = $idCategoria;
    }

    $texto = ($texto !== null) ? trim($texto) : '';
    if ($texto !== '') {
        $escapado = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $texto);
        $sql .= " AND p.nombre LIKE ? ESCAPE '!'";
        $params[] = '%' . $escapado . '%';
    }

    $sql .= ' ORDER BY p.nombre ASC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Total de un carrito [idProducto => cantidad] usando los precios del catalogo. */
function calcularTotal(array $carrito): float
{
    $cantidades = [];
    foreach ($carrito as $idProd => $cant) {
        $idInt   = (int) $idProd;
        $cantInt = (int) $cant;
        if ($idInt > 0 && $cantInt > 0) {
            $cantidades[$idInt] = ($cantidades[$idInt] ?? 0) + $cantInt;
        }
    }

    if (empty($cantidades)) {
        return 0.0;
    }

    $ids          = array_keys($cantidades);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt         = db()->prepare("SELECT id_producto, precio FROM productos WHERE id_producto IN ($placeholders) AND activo = 1");
    $stmt->execute($ids);

    $total = 0.0;
    while ($row = $stmt->fetch()) {
        $id = (int) $row['id_producto'];
        $total += (float) $row['precio'] * $cantidades[$id];
    }

    return round($total, 2);
}

/*
 * Mesas
 */

function listarMesas(): array
{
    $stmt = db()->query(
        'SELECT id_mesa, numero, capacidad, estado
           FROM mesas
          ORDER BY numero ASC'
    );
    return $stmt->fetchAll();
}

function cambiarEstadoMesa(int $idMesa, string $estado): void
{
    if (!in_array($estado, ['libre', 'ocupada'], true)) {
        return;
    }
    $stmt = db()->prepare('UPDATE mesas SET estado = ? WHERE id_mesa = ?');
    $stmt->execute([$estado, $idMesa]);
}

/*
 * Pedidos (comandas), detalle y facturas
 */

/** Convierte origen de Proyecto 2 ('rapido') al ENUM del esquema ('mostrador'). */
function origenParaDb(string $origen): string
{
    if ($origen === 'rapido' || $origen === 'mostrador') {
        return 'mostrador';
    }
    if ($origen === 'mesa') {
        return 'mesa';
    }
    throw new Exception('Origen de pedido invalido.');
}

/**
 * Crea un pedido con sus platos. $c: origen, id_mesa, comensal, id_usuario,
 * id_seccion, estado, nota, metodo_pago, cobrado.
 * $carrito: [idProducto => cantidad]. Calcula el total desde la BD.
 * Devuelve el id del pedido nuevo.
 */
function crearPedido(array $c, array $carrito): int
{
    $origenDb  = origenParaDb((string) ($c['origen'] ?? ''));
    $idMesa    = isset($c['id_mesa']) ? (int) $c['id_mesa'] : null;
    $comensal  = $c['comensal'] ?? null;
    $idUsuario = isset($c['id_usuario']) ? (int) $c['id_usuario'] : (int) ($_SESSION['idUsuario'] ?? 0);
    $idSeccion = (int) ($c['id_seccion'] ?? 1);
    $estado    = $c['estado'] ?? 'pendiente';
    $nota      = isset($c['nota']) && trim((string) $c['nota']) !== '' ? trim((string) $c['nota']) : null;
    $metodo    = $c['metodo_pago'] ?? null;
    $cobrado   = !empty($c['cobrado']) ? 1 : 0;

    if ($idUsuario <= 0) {
        throw new Exception('Usuario no valido para crear el pedido.');
    }
    if (!in_array($estado, ['pendiente', 'en_preparacion', 'listo', 'entregado', 'cancelado'], true)) {
        throw new Exception('Estado de pedido invalido.');
    }
    if ($metodo !== null) {
        validarMetodoPago($metodo);
    }

    $cantidades = [];
    foreach ($carrito as $idProd => $cant) {
        $idInt   = (int) $idProd;
        $cantInt = (int) $cant;
        if ($idInt > 0 && $cantInt > 0) {
            $cantidades[$idInt] = ($cantidades[$idInt] ?? 0) + $cantInt;
        }
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $precios = [];
        $total   = 0.0;

        if (!empty($cantidades)) {
            $ids          = array_keys($cantidades);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmtProd     = $pdo->prepare(
                "SELECT id_producto, precio FROM productos WHERE id_producto IN ($placeholders) AND activo = 1"
            );
            $stmtProd->execute($ids);

            while ($row = $stmtProd->fetch()) {
                $idP          = (int) $row['id_producto'];
                $precio       = (float) $row['precio'];
                $precios[$idP] = $precio;
                $total       += $precio * $cantidades[$idP];
            }
            $total = round($total, 2);
        }

        if (empty($precios)) {
            throw new RuntimeException('El pedido no tiene productos validos.');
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

        if (!empty($precios)) {
            $stmtDet = $pdo->prepare(
                'INSERT INTO pedido_detalle (id_pedido, id_producto, cantidad, precio, preparado)
                 VALUES (?, ?, ?, ?, 0)'
            );
            foreach ($cantidades as $idProd => $cant) {
                if (!isset($precios[$idProd])) {
                    continue;
                }
                $stmtDet->execute([$idPedido, $idProd, $cant, $precios[$idProd]]);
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

function pedidoPorId(int $idPedido): ?array
{
    $stmt = db()->prepare(
        "SELECT id_pedido, id_pedido AS numero_pedido,
                CASE WHEN origen = 'mostrador' THEN 'rapido' ELSE origen END AS origen,
                id_mesa, comensal, id_usuario, id_seccion, estado, nota,
                metodo_pago, total, cobrado, fecha_hora
           FROM pedidos
          WHERE id_pedido = ?
          LIMIT 1"
    );
    $stmt->execute([$idPedido]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/** Pedidos cuyo estado esta en la lista, del mas antiguo al mas nuevo. */
function pedidosPorEstado(array $estados): array
{
    $validos = array_values(array_intersect(
        $estados,
        ['pendiente', 'en_preparacion', 'listo', 'entregado', 'cancelado']
    ));
    if (empty($validos)) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($validos), '?'));
    $stmt = db()->prepare(
        "SELECT id_pedido, id_pedido AS numero_pedido,
                CASE WHEN origen = 'mostrador' THEN 'rapido' ELSE origen END AS origen,
                id_mesa, comensal, id_usuario, id_seccion, estado, nota,
                metodo_pago, total, cobrado, fecha_hora
           FROM pedidos
          WHERE estado IN ($placeholders)
          ORDER BY fecha_hora ASC, id_pedido ASC"
    );
    $stmt->execute($validos);
    return $stmt->fetchAll();
}

/** Pedidos "listo" en cocina que aun no se han cobrado, de una seccion. */
function pedidosListosSinCobrar(int $idSeccion): array
{
    $stmt = db()->prepare(
        "SELECT id_pedido, id_pedido AS numero_pedido,
                CASE WHEN origen = 'mostrador' THEN 'rapido' ELSE origen END AS origen,
                id_mesa, comensal, id_usuario, id_seccion, estado, nota,
                metodo_pago, total, cobrado, fecha_hora
           FROM pedidos
          WHERE estado = 'listo' AND cobrado = 0 AND id_seccion = ?
          ORDER BY fecha_hora ASC, id_pedido ASC"
    );
    $stmt->execute([$idSeccion]);
    return $stmt->fetchAll();
}

function actualizarPedido(int $idPedido, array $campos): void
{
    if (empty($campos)) {
        return;
    }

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

        if ($clave === 'estado' && !in_array($valor, ['pendiente', 'en_preparacion', 'listo', 'entregado', 'cancelado'], true)) {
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
    $sql      = 'UPDATE pedidos SET ' . implode(', ', $sets) . ' WHERE id_pedido = ?';
    $stmt     = db()->prepare($sql);
    $stmt->execute($params);
}

/**
 * Cambia el estado de un pedido desde cocina ('en_preparacion' o 'listo').
 * Solo afecta a pedidos no cobrados y no cancelados.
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

/** Platos de un pedido con nombre y precio del producto. */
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

/** Tacha / destacha un plato en cocina. */
function alternarPreparado(int $idDetalle): void
{
    $stmt = db()->prepare(
        'UPDATE pedido_detalle
            SET preparado = CASE WHEN preparado = 1 THEN 0 ELSE 1 END
          WHERE id_detalle = ?'
    );
    $stmt->execute([$idDetalle]);
}

function marcarTodoPreparado(int $idPedido): void
{
    $stmt = db()->prepare('UPDATE pedido_detalle SET preparado = 1 WHERE id_pedido = ?');
    $stmt->execute([$idPedido]);
}

/** Genera la factura de un pedido cobrado. Devuelve el id de la factura. */
function crearFactura(int $idPedido, float $total, $metodo, int $idSeccion, bool $exigirListo = false): int
{
    validarMetodoPago($metodo);

    $pdo = db();
    $pdo->beginTransaction();

    try {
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

        $totalFinal = (float) $pedido['total'];

        $stmtIns = $pdo->prepare(
            'INSERT INTO facturas (id_pedido, total, metodo_pago, fecha_hora) VALUES (?, ?, ?, ?)'
        );
        $stmtIns->execute([$idPedido, $totalFinal, $metodo, date('Y-m-d H:i:s')]);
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

/** Facturas de hoy (no canceladas), con filtros opcionales, mas recientes primero. */
function facturasDeHoy(?string $metodo = null, ?string $origen = null): array
{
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

    // Ignoramos valores fuera de la lista permitida sin lanzar excepciones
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
    $row = $stmt->fetch();
    return $row ?: null;
}

<?php
/**
 * datos.php — Capa de acceso a datos con MySQL (PDO).
 *
 * Roles: No aplica (modulo de repositorio incluido por las paginas).
 * Acciones POST/GET: Ninguna.
 * Dependencias: includes/config.php e includes/db.php.
 *
 * Toda la persistencia vive en MySQL via PDO. No se usan procedimientos
 * almacenados porque el hosting compartido InfinityFree los prohibe (error #1370);
 * las operaciones compuestas (crear pedidos y facturar) se garantizan con
 * transacciones PDO y bloqueo SELECT ... FOR UPDATE directamente en PHP.
 *
 * Se incluye con require_once __DIR__ . '/includes/datos.php'
 * (o '../includes/datos.php' dentro de php/pages/).
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

/**
 * Lista los integrantes del equipo mostrados en "Sobre Nosotros".
 * Las fotos corresponden a los archivos en img/.
 *
 * @return array<int, array<string, mixed>> Filas de la tabla equipo ordenadas por id_integrante.
 * @throws PDOException Si falla la consulta en MySQL.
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

/**
 * Valida que el metodo de pago este dentro de los valores permitidos.
 *
 * @param mixed $metodo Metodo de pago ('efectivo', 'yappy' o 'tarjeta').
 * @return void
 * @throws Exception Si el metodo de pago no es valido.
 */
function validarMetodoPago($metodo): void
{
    if (!in_array($metodo, ['efectivo', 'yappy', 'tarjeta'], true)) {
        throw new Exception('Metodo de pago invalido.');
    }
}

/*
 * Usuarios / login
 */

/**
 * Autentica un usuario activo por correo y contrasena.
 * Devuelve los datos del usuario (sin password_hash) o null si no coincide.
 *
 * @param string $email Correo electronico del usuario.
 * @param string $password Contrasena en texto plano a verificar contra el hash.
 * @return array<string, mixed>|null Datos del usuario autenticado o null.
 * @throws PDOException Si falla la consulta en MySQL.
 */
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

/**
 * Lista todas las secciones del restaurante ordenadas por id_seccion.
 *
 * @return array<int, array<string, mixed>> Arreglo de secciones.
 * @throws PDOException Si falla la consulta en MySQL.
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

/**
 * Crea una nueva seccion en estado 'activa'.
 *
 * @param string $nombre Nombre de la seccion (no vacio ni duplicado).
 * @return int ID autogenerado de la nueva seccion.
 * @throws Exception Si el nombre esta vacio o ya existe (SQLSTATE 23000).
 * @throws PDOException Si ocurre otro error de base de datos.
 */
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

/**
 * Obtiene las categorias pertenecientes a una seccion especifica.
 *
 * @param int $idSeccion ID de la seccion.
 * @return array<int, array<string, mixed>> Categorias de la seccion.
 * @throws PDOException Si falla la consulta en MySQL.
 */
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

/**
 * Obtiene todas las categorias colocando primero las de la seccion indicada.
 *
 * @param int $idSeccionPrimero ID de la seccion a priorizar en el orden.
 * @return array<int, array<string, mixed>> Todas las categorias ordenadas.
 * @throws PDOException Si falla la consulta en MySQL.
 */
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

/**
 * Crea una categoria dentro de una seccion existente.
 *
 * @param string $nombre Nombre de la categoria.
 * @param int $idSeccion ID de la seccion padre.
 * @return int ID autogenerado de la categoria creada.
 * @throws Exception Si el nombre esta vacio, la seccion no existe o hay duplicado.
 * @throws PDOException Si ocurre otro error de base de datos.
 */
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

/**
 * Elimina una categoria siempre que no tenga subcategorias asociadas.
 *
 * @param int $idCategoria ID de la categoria a eliminar.
 * @return void
 * @throws Exception Si la categoria tiene subcategorias.
 * @throws PDOException Si falla la eliminacion en MySQL.
 */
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

/**
 * Lista los usuarios activos asignados a una seccion.
 *
 * @param int $idSeccion ID de la seccion.
 * @return array<int, array<string, mixed>> Usuarios activos de la seccion.
 * @throws PDOException Si falla la consulta en MySQL.
 */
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

/**
 * Lista los cajeros (cashier) activos que no estan asignados a la seccion dada.
 *
 * @param int $idSeccion ID de la seccion a excluir.
 * @return array<int, array<string, mixed>> Cashiers disponibles para asignar.
 * @throws PDOException Si falla la consulta en MySQL.
 */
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

/**
 * Asigna o remueve (si $idSeccion es null) la seccion de un usuario cashier.
 *
 * @param int $idUsuario ID del usuario a actualizar.
 * @param int|null $idSeccion ID de la seccion destino, o null para desvincular.
 * @return void
 * @throws RuntimeException Si $idSeccion no corresponde a una seccion existente.
 * @throws PDOException Si falla la actualizacion en MySQL.
 */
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

/**
 * Busca un producto por su ID.
 *
 * @param int $idProducto ID del producto.
 * @return array<string, mixed>|null Datos del producto o null si no existe.
 * @throws PDOException Si falla la consulta en MySQL.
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

/**
 * Obtiene los productos activos marcados como mas vendidos.
 *
 * @return array<int, array<string, mixed>> Lista de productos destacados.
 * @throws PDOException Si falla la consulta en MySQL.
 */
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

/**
 * Busca productos activos filtrados opcionalmente por categoria y texto.
 *
 * @param int|null $idCategoria ID de categoria para filtrar, o null para todas.
 * @param string|null $texto Subcadena a buscar en el nombre del producto.
 * @return array<int, array<string, mixed>> Productos ordenados alfabeticamente.
 * @throws PDOException Si falla la consulta en MySQL.
 */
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
        // Escapa comodines LIKE (!, %, _) para tratar la busqueda como texto literal
        $escapado = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $texto);
        $sql .= " AND p.nombre LIKE ? ESCAPE '!'";
        $params[] = '%' . $escapado . '%';
    }

    $sql .= ' ORDER BY p.nombre ASC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Calcula el total monetario de un carrito usando los precios vigentes en BD.
 *
 * @param array<int|string, int|string> $carrito Mapa [idProducto => cantidad].
 * @return float Total redondeado a 2 decimales.
 * @throws PDOException Si falla la consulta de precios en MySQL.
 */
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

/**
 * Lista todos los productos del inventario con su seccion, categoria y subcategoria.
 * Incluye activos e inactivos para permitir su administracion.
 *
 * @return array<int, array<string, mixed>> Lista completa de productos.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function listarInventario(): array
{
    $stmt = db()->prepare(
        'SELECT p.id_producto, p.id_subcategoria, p.nombre, p.precio, p.stock,
                p.emoji, p.mas_vendido, p.activo,
                s.nombre AS subcategoria,
                c.id_categoria, c.nombre AS categoria,
                sec.id_seccion, sec.nombre AS seccion
           FROM productos p
           INNER JOIN subcategorias s ON s.id_subcategoria = p.id_subcategoria
           INNER JOIN categorias c ON c.id_categoria = s.id_categoria
           INNER JOIN secciones sec ON sec.id_seccion = c.id_seccion
          ORDER BY sec.nombre ASC, c.nombre ASC, s.nombre ASC, p.nombre ASC'
    );
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Lista todas las subcategorias del menu con su categoria y seccion.
 *
 * @return array<int, array<string, mixed>> Arreglo de subcategorias ordenadas.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function listarSubcategorias(): array
{
    $stmt = db()->prepare(
        'SELECT s.id_subcategoria, s.nombre, s.id_categoria,
                c.nombre AS categoria,
                sec.id_seccion, sec.nombre AS seccion
           FROM subcategorias s
           INNER JOIN categorias c ON c.id_categoria = s.id_categoria
           INNER JOIN secciones sec ON sec.id_seccion = c.id_seccion
          ORDER BY sec.nombre ASC, c.nombre ASC, s.nombre ASC'
    );
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Valida y normaliza los campos de un producto antes de guardar en BD.
 *
 * @param array<string, mixed> $datos Campos del producto (nombre, precio, stock,
 *        id_subcategoria, emoji, mas_vendido).
 * @return array<string, mixed> Datos validados y tipados listos para SQL.
 * @throws RuntimeException Si algun campo incumple las reglas de negocio o la subcategoria no existe.
 * @throws PDOException Si falla la consulta de verificacion en MySQL.
 */
function validarDatosProducto(array $datos): array
{
    $nombre = trim((string) ($datos['nombre'] ?? ''));
    if ($nombre === '') {
        throw new RuntimeException('El nombre del plato es obligatorio.');
    }
    if (mb_strlen($nombre, 'UTF-8') > 120) {
        throw new RuntimeException('El nombre del plato no puede superar los 120 caracteres.');
    }

    $precioRaw = $datos['precio'] ?? null;
    if ($precioRaw === null || $precioRaw === '' || !is_numeric($precioRaw)) {
        throw new RuntimeException('El precio debe ser un numero valido.');
    }
    $precio = (float) $precioRaw;
    if (!is_finite($precio) || $precio <= 0) {
        throw new RuntimeException('El precio debe ser mayor que 0.');
    }
    $precio = round($precio, 2);

    $stock = filter_var($datos['stock'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if ($stock === false) {
        throw new RuntimeException('El stock debe ser un numero entero mayor o igual a 0.');
    }

    $idSubcategoria = filter_var($datos['id_subcategoria'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($idSubcategoria === false) {
        throw new RuntimeException('Selecciona una subcategoria valida.');
    }

    $chk = db()->prepare('SELECT 1 FROM subcategorias WHERE id_subcategoria = ? LIMIT 1');
    $chk->execute([$idSubcategoria]);
    if (!$chk->fetchColumn()) {
        throw new RuntimeException('La subcategoria seleccionada no existe.');
    }

    $emoji = trim((string) ($datos['emoji'] ?? ''));
    if ($emoji === '') {
        $emoji = '🍽️';
    }
    if (mb_strlen($emoji, 'UTF-8') > 16) {
        throw new RuntimeException('El emoji no puede superar los 16 caracteres.');
    }

    return [
        'id_subcategoria' => (int) $idSubcategoria,
        'nombre'          => $nombre,
        'precio'          => $precio,
        'stock'           => (int) $stock,
        'emoji'           => $emoji,
        'mas_vendido'     => !empty($datos['mas_vendido']) ? 1 : 0,
    ];
}

/**
 * Crea un nuevo producto activo en el inventario.
 *
 * @param array<string, mixed> $datos Datos del producto (id_subcategoria, nombre,
 *        precio, stock, emoji, mas_vendido).
 * @return int ID autogenerado del nuevo producto.
 * @throws RuntimeException Si los datos son invalidos o la subcategoria no existe.
 * @throws PDOException Si falla la insercion en MySQL.
 */
function crearProducto(array $datos): int
{
    $v    = validarDatosProducto($datos);
    $pdo  = db();
    $stmt = $pdo->prepare(
        'INSERT INTO productos (id_subcategoria, nombre, precio, stock, emoji, mas_vendido, activo)
         VALUES (?, ?, ?, ?, ?, ?, 1)'
    );
    $stmt->execute([
        $v['id_subcategoria'],
        $v['nombre'],
        $v['precio'],
        $v['stock'],
        $v['emoji'],
        $v['mas_vendido'],
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Actualiza los datos editables de un producto existente.
 *
 * @param int $idProducto ID del producto a actualizar.
 * @param array<string, mixed> $datos Datos nuevos (id_subcategoria, nombre,
 *        precio, stock, emoji, mas_vendido).
 * @return void
 * @throws RuntimeException Si el producto no existe o los datos son invalidos.
 * @throws PDOException Si falla la actualizacion en MySQL.
 */
function actualizarProducto(int $idProducto, array $datos): void
{
    if ($idProducto <= 0) {
        throw new RuntimeException('Producto no valido.');
    }

    $pdo = db();
    $chk = $pdo->prepare('SELECT 1 FROM productos WHERE id_producto = ? LIMIT 1');
    $chk->execute([$idProducto]);
    if (!$chk->fetchColumn()) {
        throw new RuntimeException('El producto indicado no existe.');
    }

    $v    = validarDatosProducto($datos);
    $stmt = $pdo->prepare(
        'UPDATE productos
            SET id_subcategoria = ?,
                nombre = ?,
                precio = ?,
                stock = ?,
                emoji = ?,
                mas_vendido = ?
          WHERE id_producto = ?'
    );
    $stmt->execute([
        $v['id_subcategoria'],
        $v['nombre'],
        $v['precio'],
        $v['stock'],
        $v['emoji'],
        $v['mas_vendido'],
        $idProducto,
    ]);
}

/**
 * Activa o desactiva un producto en el catalogo sin eliminarlo de la BD.
 *
 * @param int $idProducto ID del producto.
 * @param bool $activo True para activar, false para desactivar.
 * @return void
 * @throws RuntimeException Si el producto no existe.
 * @throws PDOException Si falla la actualizacion en MySQL.
 */
function cambiarActivoProducto(int $idProducto, bool $activo): void
{
    if ($idProducto <= 0) {
        throw new RuntimeException('Producto no valido.');
    }

    $pdo = db();
    $chk = $pdo->prepare('SELECT 1 FROM productos WHERE id_producto = ? LIMIT 1');
    $chk->execute([$idProducto]);
    if (!$chk->fetchColumn()) {
        throw new RuntimeException('El producto indicado no existe.');
    }

    $stmt = $pdo->prepare('UPDATE productos SET activo = ? WHERE id_producto = ?');
    $stmt->execute([$activo ? 1 : 0, $idProducto]);
}

/*
 * Mesas
 */

/**
 * Lista todas las mesas del salon ordenadas por numero.
 *
 * @return array<int, array<string, mixed>> Arreglo de mesas.
 * @throws PDOException Si falla la consulta en MySQL.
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

/**
 * Actualiza el estado de una mesa ('libre' u 'ocupada'); ignora otros valores.
 *
 * @param int $idMesa ID de la mesa.
 * @param string $estado Nuevo estado ('libre' o 'ocupada').
 * @return void
 * @throws PDOException Si falla la actualizacion en MySQL.
 */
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

/**
 * Convierte el origen usado en Proyecto 2 ('rapido') al ENUM del esquema ('mostrador').
 *
 * @param string $origen Origen del pedido ('rapido', 'mostrador' o 'mesa').
 * @return string Valor valido para la columna pedidos.origen ('mostrador' o 'mesa').
 * @throws Exception Si el origen no es reconocido.
 */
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
 * Crea un pedido con sus platos dentro de una transaccion PDO.
 * Calcula el total directamente desde los precios activos en BD, verifica
 * existencias suficientes con SELECT ... FOR UPDATE y descuenta el stock.
 *
 * @param array<string, mixed> $c Cabecera del pedido: origen, id_mesa, comensal,
 *        id_usuario, id_seccion, estado, nota, metodo_pago, cobrado.
 * @param array<int|string, int|string> $carrito Mapa [idProducto => cantidad].
 * @return int ID autogenerado del nuevo pedido.
 * @throws Exception Si usuario, estado, origen o metodo de pago son invalidos.
 * @throws RuntimeException Si el carrito no contiene productos activos validos o falta stock.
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
    // Transaccion atomica en PHP (sin SP por restriccion #1370 de InfinityFree) para cabecera + detalle + stock
    $pdo->beginTransaction();

    try {
        $precios = [];
        $nombres = [];
        $total   = 0.0;

        if (!empty($cantidades)) {
            $ids = array_keys($cantidades);
            // Ordenamos los IDs para bloquear las filas siempre en el mismo orden y evitar deadlocks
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

            while ($row = $stmtProd->fetch()) {
                $idP         = (int) $row['id_producto'];
                $cantPedida  = $cantidades[$idP];
                $stockActual = (int) $row['stock'];
                if ($stockActual < $cantPedida) {
                    throw new RuntimeException('Stock insuficiente para ' . $row['nombre'] . '.');
                }
                $precio        = (float) $row['precio'];
                $precios[$idP] = $precio;
                $nombres[$idP] = (string) $row['nombre'];
                $total        += $precio * $cantPedida;
            }
            $total = round($total, 2);
            // Un plato desactivado o inexistente no debe desaparecer del pedido en silencio
            if (count($precios) !== count($cantidades)) {
                throw new RuntimeException('Algun producto del pedido ya no esta disponible.');
            }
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
            $stmtStock = $pdo->prepare(
                'UPDATE productos
                    SET stock = stock - ?
                  WHERE id_producto = ? AND stock >= ?'
            );
            foreach ($cantidades as $idProd => $cant) {
                if (!isset($precios[$idProd])) {
                    continue;
                }
                $stmtDet->execute([$idPedido, $idProd, $cant, $precios[$idProd]]);
                $stmtStock->execute([$cant, $idProd, $cant]);
                if ($stmtStock->rowCount() === 0) {
                    throw new RuntimeException('Stock insuficiente para ' . $nombres[$idProd] . '.');
                }
            }
        }

        // Confirma cabecera, detalle y descuento de stock juntos
        $pdo->commit();
        return $idPedido;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            // Revierte cabecera, detalle y stock si falla cualquier paso
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Busca un pedido por su ID (convierte 'mostrador' a 'rapido').
 *
 * @param int $idPedido ID del pedido.
 * @return array<string, mixed>|null Datos del pedido o null si no existe.
 * @throws PDOException Si falla la consulta en MySQL.
 */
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

/**
 * Lista pedidos cuyo estado este en la lista indicada, del mas antiguo al mas nuevo.
 *
 * @param array<int, string> $estados Lista de estados a consultar.
 * @return array<int, array<string, mixed>> Pedidos coincidentes.
 * @throws PDOException Si falla la consulta en MySQL.
 */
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

/**
 * Obtiene pedidos marcados como 'listo' en cocina pendientes de cobro para una seccion.
 *
 * @param int $idSeccion ID de la seccion.
 * @return array<int, array<string, mixed>> Pedidos listos sin cobrar.
 * @throws PDOException Si falla la consulta en MySQL.
 */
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

    // Lista blanca de columnas modificables para evitar inyeccion SQL al armar el SET dinamico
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
 * Alterna (tacha/destacha) el indicador preparado de una linea de pedido.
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
 * Marca todas las lineas de un pedido como preparadas (preparado = 1).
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

/**
 * Genera de forma atomica la factura de un pedido y lo marca cobrado/entregado.
 * Utiliza transaccion PDO y bloqueo SELECT ... FOR UPDATE (sin SP por error #1370
 * en InfinityFree). Los parametros $total y $idSeccion no se usan internamente:
 * el monto real se lee desde pedidos.total en la base de datos.
 *
 * @param int $idPedido ID del pedido a cobrar.
 * @param float $total Parametro sin uso interno (se toma pedidos.total de BD).
 * @param mixed $metodo Metodo de pago ('efectivo', 'yappy' o 'tarjeta').
 * @param int $idSeccion Parametro sin uso interno (conservado por compatibilidad).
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
    // Transaccion atomica en PHP (sin SP por error #1370 de InfinityFree) para factura + estado de cobro
    $pdo->beginTransaction();

    try {
        // SELECT ... FOR UPDATE bloquea la fila del pedido para evitar doble cobro concurrente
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

/**
 * Obtiene las facturas emitidas hoy (excluyendo pedidos cancelados), con filtros
 * opcionales por metodo de pago y origen, ordenadas de mas reciente a mas antigua.
 *
 * @param string|null $metodo Filtro de metodo ('efectivo', 'yappy', 'tarjeta') o null.
 * @param string|null $origen Filtro de origen ('mesa', 'rapido', 'mostrador') o null.
 * @return array<int, array<string, mixed>> Lista de facturas del dia.
 * @throws PDOException Si falla la consulta en MySQL.
 */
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

/**
 * Consulta una factura por su ID junto con el origen, mesa y comensal del pedido.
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
    $row = $stmt->fetch();
    return $row ?: null;
}

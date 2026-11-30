<?php
/**
 * datos.php — Capa de acceso a datos con MySQL (PDO).
 *
 * No usa procedimientos almacenados porque InfinityFree los prohibe (error #1370);
 * las operaciones compuestas se protegen con transacciones PDO y SELECT ... FOR UPDATE.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

/*
 * Helpers privados
 */

/**
 * Verifica si existe al menos una fila con el ID indicado en una tabla.
 *
 * @param string $tabla Nombre de tabla interno (solo literales confiables).
 * @param string $columna Columna ID a comparar.
 * @param int $id Valor entero del identificador.
 * @return bool True si existe al menos un registro coincidente.
 */
function _existeRegistro(string $tabla, string $columna, int $id): bool
{
    $stmt = db()->prepare("SELECT 1 FROM $tabla WHERE $columna = ? LIMIT 1");
    $stmt->execute([$id]);
    return (bool) $stmt->fetchColumn();
}

/**
 * Valida que el ID de producto sea positivo y exista en la base de datos.
 *
 * @param int $idProducto ID del producto.
 * @return void
 * @throws RuntimeException Si el ID es invalido o el producto no existe.
 */
function _verificarProducto(int $idProducto): void
{
    if ($idProducto <= 0) {
        throw new RuntimeException('Producto no valido.');
    }
    // Verifica existencia previa porque UPDATE devuelve rowCount() = 0 si nada cambia
    if (!_existeRegistro('productos', 'id_producto', $idProducto)) {
        throw new RuntimeException('El producto indicado no existe.');
    }
}

/**
 * Filtra y consolida un carrito a enteros positivos [idProducto => cantidad].
 *
 * @param array<int|string, int|string> $carrito Carrito crudo recibido desde sesion o API.
 * @return array<int, int> Mapa normalizado con IDs y cantidades mayores a 0.
 */
function _normalizarCarrito(array $carrito): array
{
    $cantidades = [];
    foreach ($carrito as $idProd => $cant) {
        $idInt   = (int) $idProd;
        $cantInt = (int) $cant;
        if ($idInt > 0 && $cantInt > 0) {
            $cantidades[$idInt] = ($cantidades[$idInt] ?? 0) + $cantInt;
        }
    }
    return $cantidades;
}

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
 * Lista los integrantes del equipo mostrados en "Sobre Nosotros".
 *
 * @return array<int, array<string, mixed>> Filas de equipo ordenadas por ID.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function listarEquipo(): array
{
    return db()->query(
        'SELECT id_integrante, nombre, cedula, carrera, rol, resumen, foto
           FROM equipo
          ORDER BY id_integrante ASC'
    )->fetchAll();
}

/**
 * Valida que el metodo de pago pertenezca a los valores aceptados.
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
 *
 * @param string $email Correo electronico del usuario.
 * @param string $password Contrasena en texto plano.
 * @return array<string, mixed>|null Datos del usuario (sin hash) o null si falla.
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

    // Evitamos exponer el hash fuera de la capa de autenticacion
    unset($row['password_hash']);
    return $row;
}

/*
 * Secciones, categorias y asignacion de usuarios
 */

/**
 * Lista todas las secciones del restaurante ordenadas por ID.
 *
 * @return array<int, array<string, mixed>> Arreglo de secciones.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function listarSecciones(): array
{
    return db()->query(
        'SELECT id_seccion, nombre, estado
           FROM secciones
          ORDER BY id_seccion ASC'
    )->fetchAll();
}

/**
 * Crea una nueva seccion activa.
 *
 * @param string $nombre Nombre de la seccion (no vacio ni duplicado).
 * @return int ID autogenerado de la nueva seccion.
 * @throws Exception Si el nombre esta vacio o ya existe.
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
        $stmt = $pdo->prepare("INSERT INTO secciones (nombre, estado) VALUES (?, 'activa')");
        $stmt->execute([$nombre]);
        return (int) $pdo->lastInsertId();
    } catch (PDOException $e) {
        // SQLSTATE 23000 indica duplicado en indice UNIQUE
        if ($e->getCode() === '23000') {
            throw new Exception('Ya existe una seccion con ese nombre.');
        }
        throw $e;
    }
}

/**
 * Obtiene las categorias pertenecientes a una seccion.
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
 * Obtiene todas las categorias priorizando primero las de la seccion indicada.
 *
 * @param int $idSeccionPrimero ID de la seccion a mostrar primero.
 * @return array<int, array<string, mixed>> Todas las categorias ordenadas.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function categoriasOrdenadas(int $idSeccionPrimero): array
{
    // (id_seccion = ?) evalua a 1 o 0 en MySQL para priorizar la seccion indicada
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
    if (!_existeRegistro('secciones', 'id_seccion', $idSeccion)) {
        throw new Exception('La seccion indicada no existe.');
    }

    try {
        $pdo  = db();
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
 * Elimina una categoria si no tiene subcategorias asociadas.
 *
 * @param int $idCategoria ID de la categoria a eliminar.
 * @return void
 * @throws Exception Si la categoria tiene subcategorias.
 * @throws PDOException Si falla la eliminacion en MySQL.
 */
function eliminarCategoria(int $idCategoria): void
{
    if (_existeRegistro('subcategorias', 'id_categoria', $idCategoria)) {
        throw new Exception('No se puede eliminar una categoria que tiene subcategorias.');
    }

    $stmt = db()->prepare('DELETE FROM categorias WHERE id_categoria = ?');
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
 * Lista los cajeros (cashier) activos que no pertenecen a la seccion dada.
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
 * Asigna o desvincula (si $idSeccion es null) la seccion de un usuario cashier.
 *
 * @param int $idUsuario ID del usuario a actualizar.
 * @param int|null $idSeccion ID de la seccion destino, o null para desvincular.
 * @return void
 * @throws RuntimeException Si $idSeccion no corresponde a una seccion existente.
 * @throws PDOException Si falla la actualizacion en MySQL.
 */
function asignarSeccion(int $idUsuario, ?int $idSeccion): void
{
    if ($idSeccion !== null && !_existeRegistro('secciones', 'id_seccion', $idSeccion)) {
        throw new RuntimeException('Seccion no valida.');
    }

    // Restringido a rol cashier para no reasignar administradores ni cocineros
    $stmt = db()->prepare("UPDATE usuarios SET id_seccion = ? WHERE id_usuario = ? AND rol = 'cashier'");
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
    return $stmt->fetch() ?: null;
}

/**
 * Obtiene los productos activos marcados como mas vendidos.
 *
 * @return array<int, array<string, mixed>> Lista de productos destacados.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function productosMasVendidos(): array
{
    return db()->query(
        'SELECT id_producto, nombre, precio, id_subcategoria, emoji, mas_vendido, activo
           FROM productos
          WHERE mas_vendido = 1 AND activo = 1
          ORDER BY id_producto ASC'
    )->fetchAll();
}

/**
 * Busca productos activos filtrados opcionalmente por categoria y nombre.
 *
 * @param int|null $idCategoria ID de categoria a filtrar, o null para todas.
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

    $texto = trim((string) $texto);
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
 * Calcula el total monetario de un carrito segun los precios vigentes en BD.
 *
 * @param array<int|string, int|string> $carrito Mapa [idProducto => cantidad].
 * @return float Total redondeado a 2 decimales.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function calcularTotal(array $carrito): float
{
    $cantidades = _normalizarCarrito($carrito);
    if (empty($cantidades)) {
        return 0.0;
    }

    $ids          = array_keys($cantidades);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt         = db()->prepare("SELECT id_producto, precio FROM productos WHERE id_producto IN ($placeholders) AND activo = 1");
    $stmt->execute($ids);

    $total = 0.0;
    while ($row = $stmt->fetch()) {
        $total += (float) $row['precio'] * $cantidades[(int) $row['id_producto']];
    }

    return round($total, 2);
}

/**
 * Lista todos los productos del inventario (activos e inactivos) con su jerarquia.
 *
 * @return array<int, array<string, mixed>> Lista completa de productos.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function listarInventario(): array
{
    return db()->query(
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
    )->fetchAll();
}

/**
 * Lista todas las subcategorias del menu con su categoria y seccion.
 *
 * @return array<int, array<string, mixed>> Arreglo de subcategorias ordenadas.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function listarSubcategorias(): array
{
    return db()->query(
        'SELECT s.id_subcategoria, s.nombre, s.id_categoria,
                c.nombre AS categoria,
                sec.id_seccion, sec.nombre AS seccion
           FROM subcategorias s
           INNER JOIN categorias c ON c.id_categoria = s.id_categoria
           INNER JOIN secciones sec ON sec.id_seccion = c.id_seccion
          ORDER BY sec.nombre ASC, c.nombre ASC, s.nombre ASC'
    )->fetchAll();
}

/**
 * Valida y normaliza los campos de un producto antes de guardarlo en BD.
 *
 * @param array<string, mixed> $datos Campos: nombre, precio, stock, id_subcategoria, emoji, mas_vendido.
 * @return array<string, mixed> Datos validados y tipados listos para SQL.
 * @throws RuntimeException Si algun campo incumple las reglas o la subcategoria no existe.
 * @throws PDOException Si falla la verificacion en MySQL.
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
    if (!_existeRegistro('subcategorias', 'id_subcategoria', (int) $idSubcategoria)) {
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
 * @param array<string, mixed> $datos Datos del producto.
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
 * @param array<string, mixed> $datos Nuevos datos del producto.
 * @return void
 * @throws RuntimeException Si el producto no existe o los datos son invalidos.
 * @throws PDOException Si falla la actualizacion en MySQL.
 */
function actualizarProducto(int $idProducto, array $datos): void
{
    _verificarProducto($idProducto);

    $v    = validarDatosProducto($datos);
    $stmt = db()->prepare(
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
 * Activa o desactiva un producto en el catalogo sin eliminarlo.
 *
 * @param int $idProducto ID del producto.
 * @param bool $activo True para activar, false para desactivar.
 * @return void
 * @throws RuntimeException Si el producto no existe.
 * @throws PDOException Si falla la actualizacion en MySQL.
 */
function cambiarActivoProducto(int $idProducto, bool $activo): void
{
    _verificarProducto($idProducto);

    $stmt = db()->prepare('UPDATE productos SET activo = ? WHERE id_producto = ?');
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
    return db()->query(
        'SELECT id_mesa, numero, capacidad, estado
           FROM mesas
          ORDER BY numero ASC'
    )->fetchAll();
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
 * Convierte el origen de la app ('rapido') al ENUM de la BD ('mostrador').
 *
 * @param string $origen Origen del pedido ('rapido', 'mostrador' o 'mesa').
 * @return string Valor para la columna pedidos.origen ('mostrador' o 'mesa').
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

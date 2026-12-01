<?php
/**
 * Producto.php — Modelo (capa de datos, PDO). Tablas productos, categorias y subcategorias: catalogo, busqueda, inventario y calculo del total del carrito.
 * Funciones planas; cargado por includes/datos.php.
 */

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

<?php
/**
 * Seccion.php — Modelo (capa de datos, PDO). Tablas secciones y categorias: alta, listado y baja de secciones y categorias.
 * Funciones planas; cargado por includes/datos.php.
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

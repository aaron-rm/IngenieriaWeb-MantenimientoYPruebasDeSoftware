<?php
/**
 * reportes.php — Consultas de reportes, catalogo por seccion y estado del sistema.
 *
 * Roles: No aplica (modulo de repositorio incluido por api.php, estado.php y pages/reportes.php).
 * Acciones POST/GET: Ninguna.
 * Dependencias de datos.php: categoriasDeSeccion(), buscarProductos().
 */

require_once __DIR__ . '/datos.php';

/**
 * Valida que una cadena represente una fecha calendario real en formato Y-m-d.
 *
 * @param string $fecha Cadena de fecha a validar.
 * @return bool True si cumple estrictamente Y-m-d y es valida en el calendario.
 */
function esFechaValida(string $fecha): bool
{
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $fecha);
    return $dt !== false && $dt->format('Y-m-d') === $fecha;
}

/**
 * Obtiene el resumen de ventas (cantidad de facturas y monto total) por seccion
 * dentro de un rango de fechas inclusive (formato Y-m-d).
 *
 * Utiliza SQL estandar con sentencia preparada PDO (sin procedimientos almacenados
 * por restriccion #1370 de InfinityFree) y excluye pedidos cancelados.
 *
 * @param string $desde Fecha inicial en formato Y-m-d.
 * @param string $hasta Fecha final en formato Y-m-d.
 * @return array<int, array<string, mixed>> Filas con columnas: seccion, facturas, total.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function reporteVentasPorSeccion(string $desde, string $hasta): array
{
    $stmt = db()->prepare(
        "SELECT s.nombre AS seccion,
                COUNT(f.id_factura) AS facturas,
                COALESCE(SUM(f.total), 0) AS total
           FROM facturas f
           INNER JOIN pedidos p ON p.id_pedido = f.id_pedido
           INNER JOIN secciones s ON s.id_seccion = p.id_seccion
          WHERE p.estado <> 'cancelado'
            AND DATE(f.fecha_hora) BETWEEN ? AND ?
          GROUP BY s.id_seccion, s.nombre
          ORDER BY total DESC"
    );
    $stmt->execute([$desde, $hasta]);

    return $stmt->fetchAll();
}

/**
 * Lista los productos activos pertenecientes a una seccion, filtrando opcionalmente
 * por categoria y texto, reutilizando categoriasDeSeccion() y buscarProductos().
 *
 * @param int $idSeccion ID de la seccion a consultar.
 * @param int|null $idCategoria ID de categoria opcional (si no pertenece a la seccion, retorna vacio).
 * @param string $texto Texto opcional para buscar en el nombre del producto.
 * @return array<int, array<string, mixed>> Productos activos ordenados alfabeticamente.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function productosPorSeccion(int $idSeccion, ?int $idCategoria = null, string $texto = ''): array
{
    $categorias = categoriasDeSeccion($idSeccion);
    $idsCategorias = array_map(
        static fn(array $cat): int => (int) $cat['id_categoria'],
        $categorias
    );

    if ($idCategoria !== null) {
        if (!in_array($idCategoria, $idsCategorias, true)) {
            return [];
        }
        return buscarProductos($idCategoria, $texto);
    }

    $productos = [];
    foreach ($idsCategorias as $idCat) {
        foreach (buscarProductos($idCat, $texto) as $prod) {
            $productos[] = $prod;
        }
    }

    usort(
        $productos,
        static fn(array $a, array $b): int => strcasecmp((string) $a['nombre'], (string) $b['nombre'])
    );

    return $productos;
}

/**
 * Comprueba la conectividad con MySQL usando db() de includes/db.php y verifica
 * la existencia de las tablas principales del sistema.
 *
 * Devuelve metadatos de conexion sin incluir ni exponer nunca la contrasena.
 *
 * @return array<string, mixed> Estado de conexion, datos no sensibles y tablas encontradas.
 */
function estadoBaseDatos(): array
{
    $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
    $esLocal    = (PHP_SAPI === 'cli') || in_array($remoteAddr, ['127.0.0.1', '::1'], true);

    $info = [
        'host'    => '',
        'puerto'  => '',
        'base'    => '',
        'usuario' => '',
    ];

    // 1. Archivo local de credenciales (se omite 'pass' deliberadamente)
    $localFile = __DIR__ . '/../../config/database.local.php';
    if (is_file($localFile)) {
        $local = require $localFile;
        if (is_array($local)) {
            $mapaLocal = [
                'host'    => 'host',
                'puerto'  => 'port',
                'base'    => 'name',
                'usuario' => 'user',
            ];
            foreach ($mapaLocal as $destino => $origen) {
                if (isset($local[$origen]) && (is_int($local[$origen]) || (is_string($local[$origen]) && trim($local[$origen]) !== ''))) {
                    $info[$destino] = trim((string) $local[$origen]);
                }
            }
        }
    }

    // 2. Variables de entorno (se omite DB_PASS deliberadamente)
    foreach (['host' => 'DB_HOST', 'puerto' => 'DB_PORT', 'base' => 'DB_NAME', 'usuario' => 'DB_USER'] as $clave => $envKey) {
        $val = getenv($envKey);
        if ($info[$clave] === '' && $val !== false && trim($val) !== '') {
            $info[$clave] = trim($val);
        }
    }

    // 3. Respaldo en localhost / CLI equivalente al de db.php
    if ($esLocal && ($info['host'] === '' || $info['base'] === '' || $info['usuario'] === '')) {
        if ($info['host'] === '') {
            $info['host'] = '127.0.0.1';
        }
        if ($info['puerto'] === '') {
            $info['puerto'] = '3306';
        }
        if ($info['base'] === '') {
            $info['base'] = 'mipedido_db';
        }
        if ($info['usuario'] === '') {
            $info['usuario'] = 'root';
        }
    }

    if ($info['puerto'] === '') {
        $info['puerto'] = '3306';
    }

    $tablasEsperadas   = ['secciones', 'usuarios', 'productos', 'pedidos', 'facturas'];
    $tablasEncontradas = [];
    $conectada         = false;
    $error             = null;

    if ($info['host'] === '' || $info['base'] === '' || $info['usuario'] === '') {
        $error = 'Faltan credenciales de conexión en la configuración.';
    } else {
        try {
            $pdo = db();
            $conectada = true;

            $stmt = $pdo->query('SHOW TABLES');
            $existentes = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $tablasEncontradas = array_values(array_intersect($tablasEsperadas, $existentes));
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $conectada = false;
            $error = 'No se pudo consultar la base de datos.';
        }
    }

    return [
        'ok'                 => $conectada,
        'estado'             => $conectada ? 'OK' : 'fallo',
        'host'               => $info['host'],
        'puerto'             => $info['puerto'],
        'base'               => $info['base'],
        'usuario'            => $info['usuario'],
        'tablas_esperadas'   => $tablasEsperadas,
        'tablas_encontradas' => $tablasEncontradas,
        'error'              => $error,
    ];
}

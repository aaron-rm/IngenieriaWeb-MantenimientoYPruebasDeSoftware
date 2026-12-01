<?php
/**
 * reportes.php — Consultas de reportes de ventas, productos por sección y diagnóstico de BD.
 * Roles: usado por api.php, estado.php y pages/reportes.php.
 * Acciones: expone esFechaValida(), reporteVentasPorSeccion(), productosPorSeccion() y estadoBaseDatos().
 */
require_once __DIR__ . '/datos.php';

// Comprueba el formato exacto Y-m-d y descarta fechas imposibles del calendario (p. ej. 2026-02-31)
function esFechaValida(string $fecha): bool
{
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $fecha);
    return $dt !== false && $dt->format('Y-m-d') === $fecha;
}

// Usa SQL preparado directo porque InfinityFree bloquea procedimientos almacenados (error #1370)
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

// Reutiliza categoriasDeSeccion() y buscarProductos() restringiendo resultados a la sección dada
function productosPorSeccion(int $idSeccion, ?int $idCategoria = null, string $texto = ''): array
{
    $idsCategorias = array_map(
        static fn(array $cat): int => (int) $cat['id_categoria'],
        categoriasDeSeccion($idSeccion)
    );

    if ($idCategoria !== null) {
        return in_array($idCategoria, $idsCategorias, true) ? buscarProductos($idCategoria, $texto) : [];
    }

    $productos = [];
    foreach ($idsCategorias as $idCat) {
        $productos = array_merge($productos, buscarProductos($idCat, $texto));
    }
    usort($productos, static fn(array $a, array $b): int => strcasecmp((string) $a['nombre'], (string) $b['nombre']));

    return $productos;
}

// Reutiliza credencialesDb() de db.php omitiendo la contraseña para diagnóstico seguro en estado.php
function estadoBaseDatos(): array
{
    $cfg             = credencialesDb();
    $tablasEsperadas = ['secciones', 'usuarios', 'productos', 'pedidos', 'facturas'];
    $encontradas     = [];
    $conectada       = false;
    $error           = null;

    if ($cfg['host'] === '' || $cfg['name'] === '' || $cfg['user'] === '') {
        $error = 'Faltan credenciales de conexión en la configuración.';
    } else {
        try {
            $existentes  = db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
            $encontradas = array_values(array_intersect($tablasEsperadas, $existentes));
            $conectada   = true;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $error = 'No se pudo consultar la base de datos.';
        }
    }

    return [
        'ok'                 => $conectada,
        'estado'             => $conectada ? 'OK' : 'fallo',
        'host'               => $cfg['host'],
        'puerto'             => $cfg['port'],
        'base'               => $cfg['name'],
        'usuario'            => $cfg['user'],
        'tablas_esperadas'   => $tablasEsperadas,
        'tablas_encontradas' => $encontradas,
        'error'              => $error,
    ];
}

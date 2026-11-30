<?php
/**
 * api.php — Servicio web JSON del sistema MiPedido.
 *
 * Roles: Exige sesion activa ($_SESSION['rol']).
 *   - GET ?accion=productos: cualquier rol autenticado (usa seccion del usuario o ?seccion).
 *   - GET ?accion=comandas: cualquier rol autenticado.
 *   - GET ?accion=reporte: solo 'gerente' y 'supervisor'.
 * Acciones POST/GET: Solo GET.
 * Dependencias: includes/config.php, includes/reportes.php (y datos.php).
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/reportes.php';
require_once __DIR__ . '/includes/recordar.php';

/**
 * Envia una respuesta JSON con codigo HTTP y finaliza la ejecucion.
 *
 * @param array<string, mixed> $payload Datos a serializar en JSON.
 * @param int $status Codigo HTTP de respuesta.
 * @return void
 */
function responderJson(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/**
 * Valida un parametro entero opcional proveniente de $_GET.
 *
 * @param string $clave Nombre del parametro en $_GET.
 * @param int $minimo Valor minimo permitido.
 * @param int|null $porDefecto Valor por defecto si el parametro no viene o esta vacio.
 * @return int|null Entero validado o valor por defecto.
 */
function leerEnteroGet(string $clave, int $minimo, ?int $porDefecto = null): ?int
{
    if (!isset($_GET[$clave]) || $_GET[$clave] === '') {
        return $porDefecto;
    }

    if (!is_string($_GET[$clave])) {
        responderJson(['error' => "El parámetro {$clave} es inválido."], 400);
    }

    $valor = filter_var($_GET[$clave], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => $minimo],
    ]);

    if ($valor === false) {
        responderJson(['error' => "El parámetro {$clave} debe ser un entero válido."], 400);
    }

    return (int) $valor;
}

// Solo se aceptan peticiones GET
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    responderJson(['error' => 'Método no permitido.'], 405);
}

// Exige sesion iniciada sin redirigir a login.php
restaurarSesionDesdeCookie();
$rolSesion = $_SESSION['rol'] ?? null;
if (!is_string($rolSesion) || $rolSesion === '') {
    responderJson(['error' => 'No autenticado.'], 401);
}

$rawAccion = $_GET['accion'] ?? 'productos';
if (!is_string($rawAccion)) {
    responderJson(['error' => 'El parámetro accion es inválido.'], 400);
}
$accion = trim($rawAccion);

try {
    if ($accion === 'productos') {
        $idSeccionSesion = isset($_SESSION['idSeccion']) ? (int) $_SESSION['idSeccion'] : null;
        $idSeccion = $idSeccionSesion ?? (int) leerEnteroGet('seccion', 1, 1);

        $idCategoria = leerEnteroGet('categoria', 0, null);
        if ($idCategoria === 0) {
            $idCategoria = null;
        }

        $rawTexto = $_GET['texto'] ?? '';
        if (!is_string($rawTexto)) {
            responderJson(['error' => 'El parámetro texto es inválido.'], 400);
        }

        responderJson([
            'ok'   => true,
            'data' => productosPorSeccion($idSeccion, $idCategoria, trim($rawTexto)),
        ]);
    }

    if ($accion === 'comandas') {
        $pedidos = pedidosPorEstado(['pendiente', 'en_preparacion']);
        foreach ($pedidos as &$pedido) {
            $pedido['detalles'] = detallesDePedido((int) $pedido['id_pedido']);
        }
        unset($pedido);

        responderJson([
            'ok'   => true,
            'data' => $pedidos,
        ]);
    }

    if ($accion === 'reporte') {
        if (!in_array($rolSesion, ['gerente', 'supervisor'], true)) {
            responderJson(['error' => 'No autorizado.'], 403);
        }

        $rawDesde = $_GET['desde'] ?? date('Y-m-01');
        $rawHasta = $_GET['hasta'] ?? date('Y-m-d');

        if (!is_string($rawDesde) || !is_string($rawHasta)) {
            responderJson(['error' => 'Los parámetros de fecha son inválidos.'], 400);
        }

        $desde = ($rawDesde === '') ? date('Y-m-01') : trim($rawDesde);
        $hasta = ($rawHasta === '') ? date('Y-m-d') : trim($rawHasta);

        if (!esFechaValida($desde) || !esFechaValida($hasta)) {
            responderJson(['error' => 'Las fechas deben tener formato válido Y-m-d.'], 400);
        }

        if ($desde > $hasta) {
            responderJson(['error' => 'La fecha desde no puede ser mayor que hasta.'], 400);
        }

        responderJson([
            'ok'   => true,
            'data' => reporteVentasPorSeccion($desde, $hasta),
        ]);
    }

    responderJson(['error' => 'Acción no encontrada.'], 404);
} catch (Throwable $e) {
    error_log('[MiPedido API] ' . $e->getMessage());
    responderJson(['error' => 'Error interno del servidor.'], 500);
}

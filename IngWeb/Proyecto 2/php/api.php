<?php
/**
 * api.php — Servicio web JSON del sistema MiPedido.
 *
 * Roles: Exige sesion activa ($_SESSION['rol']).
 *   - GET ?accion=productos: cualquier rol autenticado (usa seccion del usuario o ?seccion).
 *   - GET ?accion=comandas: cualquier rol autenticado.
 *   - GET ?accion=reporte: solo 'gerente' y 'supervisor'.
 * Metodo: solo GET (otro metodo responde 405). Respuesta: {ok,data} o {error}.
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

/**
 * Lee un parametro de texto de $_GET (recortado); 400 si no es un string.
 *
 * @param string $clave Nombre del parametro en $_GET.
 * @param string $porDefecto Valor si el parametro no viene.
 * @return string Texto sin espacios en los extremos.
 */
function leerTextoGet(string $clave, string $porDefecto = ''): string
{
    $valor = $_GET[$clave] ?? $porDefecto;
    if (!is_string($valor)) {
        responderJson(['error' => "El parámetro {$clave} es inválido."], 400);
    }

    return trim($valor);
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

$accion = leerTextoGet('accion', 'productos');

try {
    if ($accion === 'productos') {
        // Un usuario con seccion asignada solo ve la suya; el resto elige con ?seccion
        $idSeccion = isset($_SESSION['idSeccion'])
            ? (int) $_SESSION['idSeccion']
            : (int) leerEnteroGet('seccion', 1, 1);
        $idCategoria = leerEnteroGet('categoria', 0) ?: null; // 0 = todas las categorias

        responderJson([
            'ok'   => true,
            'data' => productosPorSeccion($idSeccion, $idCategoria, leerTextoGet('texto')),
        ]);
    }

    if ($accion === 'comandas') {
        $pedidos = pedidosPorEstado(['pendiente', 'en_preparacion']);
        foreach ($pedidos as &$pedido) {
            $pedido['detalles'] = detallesDePedido((int) $pedido['id_pedido']);
        }
        unset($pedido);

        responderJson(['ok' => true, 'data' => $pedidos]);
    }

    if ($accion === 'reporte') {
        if (!in_array($rolSesion, ['gerente', 'supervisor'], true)) {
            responderJson(['error' => 'No autorizado.'], 403);
        }

        // Por defecto: del primer dia del mes a hoy
        $desde = leerTextoGet('desde') ?: date('Y-m-01');
        $hasta = leerTextoGet('hasta') ?: date('Y-m-d');

        if (!esFechaValida($desde) || !esFechaValida($hasta)) {
            responderJson(['error' => 'Las fechas deben tener formato válido Y-m-d.'], 400);
        }

        if ($desde > $hasta) {
            responderJson(['error' => 'La fecha desde no puede ser mayor que hasta.'], 400);
        }

        responderJson(['ok' => true, 'data' => reporteVentasPorSeccion($desde, $hasta)]);
    }

    responderJson(['error' => 'Acción no encontrada.'], 404);
} catch (Throwable $e) {
    error_log('[MiPedido API] ' . $e->getMessage());
    responderJson(['error' => 'Error interno del servidor.'], 500);
}

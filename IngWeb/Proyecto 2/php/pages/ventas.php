<?php
/**
 * Controlador de Diario de Ventas (facturas del turno, totales y modal de detalle).
 * Roles: cashier, supervisor, gerente. Parámetros GET: metodo, origen, verFactura. POST: ninguna.
 */
$rolesPermitidos = ['cashier', 'supervisor', 'gerente'];
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/datos.php';

// Validamos parámetros GET contra listas blancas para ignorar valores manipulados
$rawMetodo    = $_GET['metodo'] ?? null;
$rawOrigen    = $_GET['origen'] ?? null;
$filtroMetodo = (is_string($rawMetodo) && in_array($rawMetodo, ['efectivo', 'yappy', 'tarjeta'], true)) ? $rawMetodo : null;
$filtroOrigen = (is_string($rawOrigen) && in_array($rawOrigen, ['mesa', 'rapido'], true)) ? $rawOrigen : null;
$verFacturaId = (isset($_GET['verFactura']) && is_string($_GET['verFactura']))
    ? (filter_var($_GET['verFactura'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null)
    : null;

$facturas = facturasDeHoy($filtroMetodo, $filtroOrigen);

// Acumulamos totales por método de pago en una sola pasada sobre las facturas del turno
$totales = ['dia' => 0.0, 'efectivo' => 0.0, 'yappy' => 0.0, 'tarjeta' => 0.0];
foreach ($facturas as $r) {
    $monto  = (float) $r['total'];
    $metodo = $r['metodo_pago'];
    $totales['dia'] += $monto;
    if (isset($totales[$metodo])) {
        $totales[$metodo] += $monto;
    }
}

$facturaDetalle = null;
$facturaItems   = [];
if ($verFacturaId !== null) {
    $facturaDetalle = facturaPorId($verFacturaId) ?: null;
    if ($facturaDetalle !== null) {
        $facturaItems = detallesDePedido((int) $facturaDetalle['id_pedido']);
    }
}

require __DIR__ . '/../views/pages/ventas.php';

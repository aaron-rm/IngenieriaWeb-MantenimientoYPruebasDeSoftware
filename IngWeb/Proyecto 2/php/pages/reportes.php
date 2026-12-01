<?php
/**
 * Controlador de Reportes (reporte de ventas por sección en un rango de fechas).
 * Roles: supervisor, gerente. Parámetros GET: desde (Y-m-d), hasta (Y-m-d). POST: ninguna.
 */
$rolesPermitidos = ['supervisor', 'gerente'];
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/reportes.php';

$hoy = date('Y-m-d');
// Verifica is_string para evitar avisos si se recibe un arreglo en la query string
$desde = isset($_GET['desde']) ? (is_string($_GET['desde']) ? trim($_GET['desde']) : '') : $hoy;
$hasta = isset($_GET['hasta']) ? (is_string($_GET['hasta']) ? trim($_GET['hasta']) : '') : $hoy;

$error         = null;
$filas         = [];
$totalFacturas = 0;
$totalGeneral  = 0.0;

if (!esFechaValida($desde) || !esFechaValida($hasta)) {
    $error = 'Las fechas deben tener un formato válido (YYYY-MM-DD).';
// Con formato YYYY-MM-DD válido el orden lexicográfico coincide con el cronológico
} elseif ($desde > $hasta) {
    $error = 'La fecha "Desde" no puede ser mayor que la fecha "Hasta".';
} else {
    try {
        $filas         = reporteVentasPorSeccion($desde, $hasta);
        $totalFacturas = (int) array_sum(array_column($filas, 'facturas'));
        $totalGeneral  = (float) array_sum(array_column($filas, 'total'));
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $error = 'Error de base de datos al consultar el reporte. Intenta de nuevo.';
    }
}

$totalGeneralFmt = number_format($totalGeneral, 2);

require __DIR__ . '/../views/pages/reportes.php';

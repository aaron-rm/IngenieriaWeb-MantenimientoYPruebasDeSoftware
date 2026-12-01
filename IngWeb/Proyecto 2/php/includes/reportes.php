<?php
/**
 * reportes.php — Validacion de fechas de reportes; las consultas (ventas, productos por seccion, estado de BD) viven en models/Reporte.php.
 * Roles: usado por api.php, estado.php y pages/reportes.php.
 */
require_once __DIR__ . '/datos.php';

// Comprueba el formato exacto Y-m-d y descarta fechas imposibles del calendario (p. ej. 2026-02-31)
function esFechaValida(string $fecha): bool
{
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $fecha);
    return $dt !== false && $dt->format('Y-m-d') === $fecha;
}


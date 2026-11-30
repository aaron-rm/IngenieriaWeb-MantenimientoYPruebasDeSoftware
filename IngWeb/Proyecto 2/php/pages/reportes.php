<?php
/**
 * ============================================================
 * reportes.php — Reporte de ventas por seccion entre fechas.
 *
 * Consulta en MySQL las facturas emitidas entre las fechas 'desde' y 'hasta'
 * (por defecto hoy), agrupadas por seccion, con fila de total general.
 *
 * Roles: $rolesPermitidos = ['supervisor', 'gerente'].
 * Acciones POST/GET:
 *   - GET desde (Y-m-d): fecha inicial del reporte (por defecto hoy).
 *   - GET hasta (Y-m-d): fecha final del reporte (por defecto hoy).
 *   - POST: ninguna.
 * Dependencias: includes/auth-check.php, includes/reportes.php.
 * ============================================================
 */

$rolesPermitidos = ['supervisor', 'gerente'];
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/reportes.php';

$hoy      = date('Y-m-d');
$rawDesde = $_GET['desde'] ?? $hoy;
$rawHasta = $_GET['hasta'] ?? $hoy;

$desde = is_string($rawDesde) ? trim($rawDesde) : '';
$hasta = is_string($rawHasta) ? trim($rawHasta) : '';

$error         = null;
$filas         = [];
$totalFacturas = 0;
$totalGeneral  = 0.0;

if (!esFechaValida($desde) || !esFechaValida($hasta)) {
    $error = 'Las fechas deben tener un formato válido (YYYY-MM-DD).';
} elseif ($desde > $hasta) {
    $error = 'La fecha "Desde" no puede ser mayor que la fecha "Hasta".';
} else {
    try {
        $filas = reporteVentasPorSeccion($desde, $hasta);
        foreach ($filas as $fila) {
            $totalFacturas += (int) $fila['facturas'];
            $totalGeneral  += (float) $fila['total'];
        }
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $error = 'Error de base de datos al consultar el reporte. Intenta de nuevo.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes · MiPedido</title>
    <link rel="stylesheet" href="<?= CSS_URL ?>main.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>layout.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>ventas.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>reportes.css">
</head>
<body>

<?php require __DIR__ . '/../includes/header.php'; ?>

<main class="main-content" style="min-height:auto">

    <div class="ventas-toprow">
        <div class="ventas-title-col">
            <h1 class="page-title">Reporte de ventas por sección</h1>
            <span class="ventas-turno">Resumen consolidado por rango de fechas</span>
        </div>

        <form method="get" action="reportes.php" class="reportes-filters">
            <div class="reportes-field">
                <label for="desde">Desde</label>
                <input type="date" id="desde" name="desde"
                       value="<?= htmlspecialchars($desde, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="reportes-field">
                <label for="hasta">Hasta</label>
                <input type="date" id="hasta" name="hasta"
                       value="<?= htmlspecialchars($hasta, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <button type="submit" class="btn-primary">Consultar</button>
        </form>
    </div>

    <?php if ($error !== null): ?>
        <div class="alert-box alert-error">⚠ <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php else: ?>
        <div class="reportes-summary">
            <div class="summary-card">
                <div class="summary-label">Total facturas</div>
                <div class="summary-val"><?= $totalFacturas ?></div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Total general</div>
                <div class="summary-val pink">$<?= number_format($totalGeneral, 2) ?></div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Período consultado</div>
                <div class="reportes-periodo">
                    <?= htmlspecialchars($desde, ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars($hasta, ENT_QUOTES, 'UTF-8') ?>
                </div>
            </div>
        </div>

        <div class="ventas-table-card">
            <table class="data-table reportes-table">
                <thead>
                    <tr>
                        <th>Sección</th>
                        <th>Facturas</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($filas)): ?>
                    <tr>
                        <td colspan="3" style="text-align:center;color:var(--text-muted);padding:32px">
                            Sin ventas registradas en el rango seleccionado
                        </td>
                    </tr>
                <?php else: foreach ($filas as $fila): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $fila['seccion'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="fact-num"><?= (int) $fila['facturas'] ?></td>
                        <td class="fact-total">$<?= number_format((float) $fila['total'], 2) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
                <tfoot>
                    <tr class="reportes-total-row">
                        <td>Total general</td>
                        <td class="fact-num"><?= $totalFacturas ?></td>
                        <td class="fact-total">$<?= number_format($totalGeneral, 2) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>

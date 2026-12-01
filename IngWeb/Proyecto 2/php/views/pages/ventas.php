<?php
/**
 * Vista de Diario de Ventas (facturas del turno, totales y modal de detalle).
 * Variables: $filtroMetodo, $filtroOrigen, $facturas, $totales, $facturaDetalle, $facturaItems.
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diario de Ventas · MiPedido</title>
    <link rel="stylesheet" href="<?= CSS_URL ?>main.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>layout.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>ventas.css">
</head>
<body>

<?php require __DIR__ . '/../../includes/header.php'; ?>

<main class="main-content" style="min-height:auto">

    <div class="ventas-toprow">
        <div class="ventas-title-col"><h1 class="page-title">Diario de ventas</h1></div>
        <form method="get" action="ventas.php" class="ventas-filters">
            <span class="turno-pill">Turno: hoy</span>
            <select class="filter-select" name="metodo" data-auto-submit>
                <option value="">Metodo ▾</option>
                <option value="efectivo" <?= ($filtroMetodo === 'efectivo') ? 'selected' : '' ?>>Efectivo</option>
                <option value="yappy"    <?= ($filtroMetodo === 'yappy') ? 'selected' : '' ?>>Yappy</option>
                <option value="tarjeta"  <?= ($filtroMetodo === 'tarjeta') ? 'selected' : '' ?>>Tarjeta</option>
            </select>
            <select class="filter-select" name="origen" data-auto-submit>
                <option value="">Origen ▾</option>
                <option value="mesa"   <?= ($filtroOrigen === 'mesa') ? 'selected' : '' ?>>Mesa</option>
                <option value="rapido" <?= ($filtroOrigen === 'rapido') ? 'selected' : '' ?>>Rapido</option>
            </select>
        </form>
    </div>

    <div class="summary-row">
        <div class="summary-card">
            <div class="summary-label">Facturas turno</div>
            <div class="summary-val"><?= count($facturas) ?></div>
        </div>
        <div class="summary-card">
            <div class="summary-label">Total turno</div>
            <div class="summary-val pink">$<?= number_format($totales['dia'], 2) ?></div>
        </div>
        <div class="summary-card">
            <div class="summary-label">Efectivo · Yappy · Tarjeta</div>
            <div class="breakdown-row">
                <div class="breakdown-item"><span class="method">Efectivo</span><span class="amount">$<?= number_format($totales['efectivo'], 2) ?></span></div>
                <div class="breakdown-item"><span class="method">Yappy</span><span class="amount">$<?= number_format($totales['yappy'], 2) ?></span></div>
                <div class="breakdown-item"><span class="method">Tarjeta</span><span class="amount">$<?= number_format($totales['tarjeta'], 2) ?></span></div>
            </div>
        </div>
    </div>

    <div class="ventas-table-card">
        <table class="data-table">
            <thead>
                <tr><th>Fact.</th><th>Hora</th><th>Origen</th><th>Metodo Pago</th><th>Total</th><th>Acciones</th></tr>
            </thead>
            <tbody>
            <?php if (empty($facturas)): ?>
                <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:32px">Sin facturas</td></tr>
            <?php else: foreach ($facturas as $r):
                $idFactura = (int) $r['id_factura'];
                $metodo    = $r['metodo_pago'];
                $origenLbl = ($r['origen'] === 'mesa')
                    ? ('Mesa ' . (int) $r['id_mesa'] . ($r['comensal'] !== null ? ' · ' . $r['comensal'] : ''))
                    : 'Rapido';
                $pillClass = ($metodo === 'efectivo') ? 'pill-efectivo' : (($metodo === 'tarjeta') ? 'pill-tarjeta' : 'pill-yappy-rest');
            ?>
                <tr>
                    <td class="fact-num">#<?= $idFactura ?></td>
                    <td class="fact-hora"><?= date('H:i', strtotime($r['fecha_hora'])) ?></td>
                    <td><?= htmlspecialchars($origenLbl) ?></td>
                    <td><span class="<?= $pillClass ?>"><?= htmlspecialchars(ucfirst($metodo)) ?></span></td>
                    <td class="fact-total">$<?= number_format((float) $r['total'], 2) ?></td>
                    <td>
                        <div class="action-links">
                            <a class="action-link" href="ventas.php?verFactura=<?= $idFactura ?>&metodo=<?= urlencode($filtroMetodo ?? '') ?>&origen=<?= urlencode($filtroOrigen ?? '') ?>">Ver</a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($facturaDetalle !== null): ?>
    <div class="modal-backdrop open">
        <div class="modal" style="max-width:520px">
            <div class="modal-header">
                <div class="modal-title">Factura #<?= (int) $facturaDetalle['id_factura'] ?></div>
                <a href="ventas.php" class="modal-close">✕</a>
            </div>
            <div class="factura-detail">
                <div class="factura-meta-row">
                    <div class="factura-meta-item"><span class="factura-meta-label">Hora</span><span class="factura-meta-val"><?= date('H:i', strtotime($facturaDetalle['fecha_hora'])) ?></span></div>
                    <div class="factura-meta-item"><span class="factura-meta-label">Origen</span><span class="factura-meta-val"><?= htmlspecialchars(($facturaDetalle['origen'] === 'mesa') ? 'Mesa ' . (int) $facturaDetalle['id_mesa'] : 'Rapido') ?></span></div>
                    <div class="factura-meta-item"><span class="factura-meta-label">Metodo</span><span class="factura-meta-val"><?= htmlspecialchars($facturaDetalle['metodo_pago']) ?></span></div>
                </div>
                <div class="factura-items">
                <?php foreach ($facturaItems as $ri): ?>
                    <div class="factura-item-row">
                        <span><?= (int) $ri['cantidad'] ?>× <?= htmlspecialchars($ri['nombre']) ?></span>
                        <span>$<?= number_format($ri['cantidad'] * $ri['precio'], 2) ?></span>
                    </div>
                <?php endforeach; ?>
                </div>
                <div class="factura-total-row"><span>Total</span><span class="total-amount">$<?= number_format($facturaDetalle['total'], 2) ?></span></div>
            </div>
            <a href="ventas.php" class="btn-secondary btn-full" style="text-decoration:none;text-align:center;display:block">Cerrar</a>
        </div>
    </div>
    <?php endif; ?>

</main>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>

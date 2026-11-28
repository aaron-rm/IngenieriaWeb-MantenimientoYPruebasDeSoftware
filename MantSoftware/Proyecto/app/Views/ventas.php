<div class="ventas-toprow">
    <div class="ventas-title-col">
        <h1 class="page-title">Diario de ventas</h1>
    </div>

    <form method="get" action="<?= url('ventas.php') ?>" class="ventas-filters">
        <span class="turno-pill">Turno: hoy</span>
        <select class="filter-select" name="metodo" data-auto-submit>
            <option value="">Método ▾</option>
            <?php foreach (RESTAURANT['payment_methods'] as $clave => $etiqueta): ?>
                <option value="<?= e($clave) ?>" <?= $metodo === $clave ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="filter-select" name="origen" data-auto-submit>
            <option value="">Origen ▾</option>
            <option value="mesa" <?= $origen === 'mesa' ? 'selected' : '' ?>>Mesa</option>
            <option value="mostrador" <?= $origen === 'mostrador' ? 'selected' : '' ?>>Mostrador</option>
        </select>
    </form>
</div>

<div class="summary-row">
    <div class="summary-card">
        <div class="summary-label">Facturas del día</div>
        <div class="summary-val"><?= (int) ($resumen['facturas'] ?? 0) ?></div>
    </div>
    <div class="summary-card">
        <div class="summary-label">Total del día</div>
        <div class="summary-val pink"><?= format_money($resumen['total'] ?? 0) ?></div>
    </div>
    <div class="summary-card">
        <div class="summary-label">Efectivo · Yappy · Tarjeta</div>
        <div class="breakdown-row">
            <div class="breakdown-item"><span class="method">Efectivo</span><span class="amount"><?= format_money($resumen['efectivo'] ?? 0) ?></span></div>
            <div class="breakdown-item"><span class="method">Yappy</span><span class="amount"><?= format_money($resumen['yappy'] ?? 0) ?></span></div>
            <div class="breakdown-item"><span class="method">Tarjeta</span><span class="amount"><?= format_money($resumen['tarjeta'] ?? 0) ?></span></div>
        </div>
    </div>
</div>

<div class="ventas-table-card">
    <table class="data-table">
        <thead>
            <tr><th>Fact.</th><th>Hora</th><th>Origen</th><th>Método de pago</th><th>Total</th><th>Acciones</th></tr>
        </thead>
        <tbody>
            <?php if (!$facturas): ?>
                <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:32px">Sin facturas</td></tr>
            <?php else: ?>
                <?php foreach ($facturas as $factura): ?>
                    <?php
                    $origenFactura = $factura['origen'] === 'mesa'
                        ? 'Mesa ' . (int) $factura['id_mesa'] . ($factura['comensal'] ? ' · ' . $factura['comensal'] : '')
                        : 'Mostrador';
                    $pill = $factura['metodo_pago'] === 'efectivo'
                        ? 'pill-efectivo'
                        : ($factura['metodo_pago'] === 'tarjeta' ? 'pill-tarjeta' : 'pill-yappy-rest');
                    $enlace = 'ventas.php?ver=' . (int) $factura['id_factura']
                        . '&metodo=' . urlencode($metodo)
                        . '&origen=' . urlencode($origen);
                    ?>
                    <tr>
                        <td class="fact-num">#<?= (int) $factura['id_factura'] ?></td>
                        <td class="fact-hora"><?= format_date($factura['fecha_hora'], 'H:i') ?></td>
                        <td><?= e($origenFactura) ?></td>
                        <td><span class="<?= $pill ?>"><?= e(payment_label($factura['metodo_pago'])) ?></span></td>
                        <td class="fact-total"><?= format_money($factura['total']) ?></td>
                        <td><a class="action-link" href="<?= url($enlace) ?>">Ver</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($detalle !== null): ?>
    <div class="modal-backdrop open">
        <div class="modal" style="max-width:520px">
            <div class="modal-header">
                <div class="modal-title">Factura #<?= (int) $detalle['id_factura'] ?></div>
                <a href="<?= url('ventas.php') ?>" class="modal-close">✕</a>
            </div>

            <div class="factura-detail">
                <div class="factura-meta-row">
                    <div class="factura-meta-item">
                        <span class="factura-meta-label">Hora</span>
                        <span class="factura-meta-val"><?= format_date($detalle['fecha_hora'], 'H:i') ?></span>
                    </div>
                    <div class="factura-meta-item">
                        <span class="factura-meta-label">Origen</span>
                        <span class="factura-meta-val"><?= $detalle['origen'] === 'mesa' ? 'Mesa ' . (int) $detalle['id_mesa'] : 'Mostrador' ?></span>
                    </div>
                    <div class="factura-meta-item">
                        <span class="factura-meta-label">Método</span>
                        <span class="factura-meta-val"><?= e(payment_label($detalle['metodo_pago'])) ?></span>
                    </div>
                </div>

                <div class="factura-items">
                    <?php foreach ($detalle['items'] as $item): ?>
                        <div class="factura-item-row">
                            <span><?= (int) $item['cantidad'] ?>× <?= e($item['nombre']) ?></span>
                            <span><?= format_money((float) $item['cantidad'] * (float) $item['precio']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="factura-total-row">
                    <span>Total</span>
                    <span class="total-amount"><?= format_money($detalle['total']) ?></span>
                </div>
            </div>

            <a href="<?= url('ventas.php') ?>" class="btn-secondary btn-full" style="text-decoration:none;text-align:center;display:block">Cerrar</a>
        </div>
    </div>
<?php endif; ?>

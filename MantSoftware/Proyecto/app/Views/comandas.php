<div class="comandas-header">
    <div>
        <div class="page-title" style="color:#fff">Comandas</div>
        <div class="page-subtitle" style="color:rgba(255,255,255,.5)">Cocina · se actualiza cada 6 segundos</div>
    </div>
</div>

<div class="rules-bar">
    <span>📌 Tachar plato = ya preparado</span>
    <span>·</span>
    <span>"Listo" saca la comanda de la fila</span>
    <span>·</span>
    <span>Orden de entrada ↑ arriba</span>
</div>

<div class="comanda-grid">
    <?php foreach ($pedidos as $pedido): ?>
        <?php
        $idPedido = (int) $pedido['id_pedido'];
        $lineas = $detalles[$idPedido] ?? [];
        $todosListos = array_reduce(
            $lineas,
            fn (bool $listo, array $linea): bool => $listo && (bool) $linea['preparado'],
            true
        );
        $origen = $pedido['id_mesa'] !== null
            ? 'Mesa ' . (int) $pedido['mesa'] . ' · ' . $pedido['comensal']
            : 'Mostrador';
        ?>
        <div class="comanda-card <?= $todosListos ? 'all-done' : '' ?>">
            <div class="card-accent"></div>

            <div class="comanda-card-header">
                <div>
                    <div class="comanda-num">#<?= $idPedido ?></div>
                    <div class="comanda-origin"><?= e($origen) ?></div>
                </div>
                <div class="comanda-time"><?= format_date($pedido['fecha_hora'], 'H:i') ?></div>
            </div>

            <div class="comanda-items">
                <?php foreach ($lineas as $linea): ?>
                    <form method="post" action="<?= url('comandas.php') ?>" style="display:flex;align-items:center;gap:8px;padding:6px 8px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="preparado">
                        <input type="hidden" name="id_detalle" value="<?= (int) $linea['id_detalle'] ?>">
                        <input type="hidden" name="preparado" value="<?= $linea['preparado'] ? '0' : '1' ?>">
                        <button type="submit" class="item-check" style="cursor:pointer"><?= $linea['preparado'] ? '✓' : '' ?></button>
                        <span style="font-size:13px;<?= $linea['preparado'] ? 'text-decoration:line-through;color:#999' : 'color:#1a1a1a' ?>">
                            <?= (int) $linea['cantidad'] ?>× <?= e($linea['nombre']) ?>
                        </span>
                    </form>
                <?php endforeach; ?>

                <?php if ($pedido['nota'] !== null): ?>
                    <div class="item-note" style="padding:0 8px">📝 <?= e($pedido['nota']) ?></div>
                <?php endif; ?>
            </div>

            <div class="comanda-footer">
                <?php if ($todosListos): ?>
                    <form method="post" action="<?= url('comandas.php') ?>" style="width:100%">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="estado">
                        <input type="hidden" name="id_pedido" value="<?= $idPedido ?>">
                        <input type="hidden" name="estado" value="listo">
                        <button type="submit" class="btn-listo-full">✓ Listo — sale de la fila</button>
                    </form>
                <?php else: ?>
                    <form method="post" action="<?= url('comandas.php') ?>" style="flex:1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="estado">
                        <input type="hidden" name="id_pedido" value="<?= $idPedido ?>">
                        <input type="hidden" name="estado" value="en_preparacion">
                        <button type="submit" class="estado-btn proceso <?= $pedido['estado'] === 'en_preparacion' ? '' : 'inactive' ?>">En proceso</button>
                    </form>
                    <form method="post" action="<?= url('comandas.php') ?>" style="flex:1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="estado">
                        <input type="hidden" name="id_pedido" value="<?= $idPedido ?>">
                        <input type="hidden" name="estado" value="listo">
                        <button type="submit" class="estado-btn listo">Listo</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if (!$pedidos): ?>
        <div class="empty-queue">
            <span class="empty-icon">✅</span>
            <span>Fila vacía · Queue clear</span>
        </div>
    <?php endif; ?>
</div>

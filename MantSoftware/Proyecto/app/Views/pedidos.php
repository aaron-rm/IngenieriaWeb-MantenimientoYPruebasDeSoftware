<?php
$filtros = ['seccion' => $seccionId];

if ($texto !== '') {
    $filtros['texto'] = $texto;
}

$urlCategoria = fn (?int $id) => url('pedidos.php?' . http_build_query(
    $filtros + ($id !== null ? ['categoria' => $id] : [])
));

$contexto = [
    'seccion' => $seccionId,
    'categoria' => $categoriaId ?? '',
    'texto' => $texto,
];

$puedeCobrar = \MiPedido\Core\Auth::can(['gerente', 'supervisor', 'cashier']);
?>

<?php if (\MiPedido\Core\Auth::sectionId() === null): ?>
<form method="get" action="<?= url('pedidos.php') ?>" class="card" style="margin-bottom:16px">
    <div style="display:flex;align-items:center;gap:10px">
        <label style="font-size:12px;font-weight:700">Sección:</label>
        <select name="seccion" data-auto-submit style="padding:8px 12px;border-radius:6px;border:1px solid var(--card-border)">
            <?php foreach ($secciones as $seccion): ?>
                <option value="<?= (int) $seccion['id_seccion'] ?>" <?= (int) $seccion['id_seccion'] === $seccionId ? 'selected' : '' ?>>
                    <?= e($seccion['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</form>
<?php endif; ?>

<form method="post" action="<?= url('pedidos.php') ?>" class="card" style="margin-bottom:16px">
    <?= csrf_field() ?>
    <input type="hidden" name="accion" value="punto">

    <div style="display:flex;flex-wrap:wrap;align-items:end;gap:12px">
        <label style="font-size:12px;font-weight:700">
            Punto de venta
            <select name="mesa" style="display:block;margin-top:4px;padding:8px 12px;border-radius:6px;border:1px solid var(--card-border)">
                <option value="0">Mostrador</option>
                <?php foreach ($mesas as $mesa): ?>
                    <option value="<?= (int) $mesa['id_mesa'] ?>" <?= $mesaActual === (int) $mesa['id_mesa'] ? 'selected' : '' ?>>
                        Mesa <?= (int) $mesa['numero'] ?> (<?= (int) $mesa['capacidad'] ?> p.)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label style="font-size:12px;font-weight:700">
            Comensal
            <input type="text" name="comensal" value="<?= e($comensal) ?>" maxlength="10"
                   style="display:block;margin-top:4px;padding:8px 12px;border-radius:6px;border:1px solid var(--card-border);width:90px">
        </label>

        <button type="submit" class="btn-secondary">Cambiar punto</button>
    </div>
</form>

<?php if ($porCobrar): ?>
<section class="card" style="margin-bottom:16px">
    <div class="page-subtitle" style="font-weight:700;margin-bottom:8px">🔔 Listos en cocina · esperando cobro</div>
    <div style="display:flex;flex-wrap:wrap;gap:10px">
        <?php foreach ($porCobrar as $pedido): ?>
            <form method="post" action="<?= url('pedidos.php') ?>"
                  style="display:flex;align-items:center;gap:8px;background:var(--content-bg);border:1px solid var(--card-border);border-radius:8px;padding:8px 12px">
                <?= csrf_field() ?>
                <input type="hidden" name="accion" value="cobrar_pedido">
                <input type="hidden" name="id_pedido" value="<?= (int) $pedido['id_pedido'] ?>">
                <span style="font-size:12px;font-weight:700">
                    #<?= (int) $pedido['id_pedido'] ?> ·
                    <?= $pedido['id_mesa'] ? 'Mesa ' . (int) $pedido['mesa'] : 'Mostrador' ?> ·
                    <?= format_money($pedido['total']) ?>
                </span>
                <select name="metodo_pago" style="font-size:11px;padding:4px;border-radius:4px">
                    <?php foreach (RESTAURANT['payment_methods'] as $clave => $etiqueta): ?>
                        <option value="<?= e($clave) ?>"><?= e($etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn-primary" style="font-size:11px;padding:6px 10px">Cobrar</button>
            </form>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<div class="orders-layout">
    <section class="products-panel">
        <div class="orders-toprow">
            <form method="get" action="<?= url('pedidos.php') ?>" class="search-bar" style="flex:1">
                <input type="hidden" name="seccion" value="<?= (int) $seccionId ?>">
                <?php if ($categoriaId !== null): ?>
                    <input type="hidden" name="categoria" value="<?= (int) $categoriaId ?>">
                <?php endif; ?>
                <span class="search-icon">🔍</span>
                <input type="text" name="texto" value="<?= e($texto) ?>" placeholder="Buscar producto...">
            </form>
            <span class="section-badge">Sección: <?= e($seccionNombre) ?></span>
        </div>

        <div class="bestsellers-row">
            <div class="row-label">Más vendidos · <span style="font-weight:400;text-transform:none">toca para agregar</span></div>
            <div class="bestsellers-chips">
                <?php foreach ($masVendidos as $producto): ?>
                    <form method="post" action="<?= url('pedidos.php') ?>" style="display:inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="agregar">
                        <input type="hidden" name="id_producto" value="<?= (int) $producto['id_producto'] ?>">
                        <?php foreach ($contexto as $clave => $valor): ?>
                            <input type="hidden" name="<?= e($clave) ?>" value="<?= e($valor) ?>">
                        <?php endforeach; ?>
                        <button type="submit" class="bestseller-chip" style="border:1px solid var(--card-border)" <?= (int) $producto['stock'] <= 0 ? 'disabled' : '' ?>>
                            <span><?= e($producto['nombre']) ?></span>
                            <span class="chip-price"><?= format_money($producto['precio']) ?> · <?= (int) $producto['stock'] <= 0 ? 'Agotado' : (int) $producto['stock'] ?></span>
                        </button>
                    </form>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="cat-tabs">
            <a class="cat-tab <?= $categoriaId === null ? 'active' : '' ?>" href="<?= $urlCategoria(null) ?>">Todas</a>
            <?php foreach ($categorias as $categoria): ?>
                <a class="cat-tab <?= (int) $categoria['id_categoria'] === $categoriaId ? 'active' : '' ?>"
                   href="<?= $urlCategoria((int) $categoria['id_categoria']) ?>">
                    <?= e($categoria['nombre']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="product-grid">
            <?php foreach ($productos as $producto): ?>
                <form method="post" action="<?= url('pedidos.php') ?>" style="display:contents">
                    <?= csrf_field() ?>
                    <input type="hidden" name="accion" value="agregar">
                    <input type="hidden" name="id_producto" value="<?= (int) $producto['id_producto'] ?>">
                    <?php foreach ($contexto as $clave => $valor): ?>
                        <input type="hidden" name="<?= e($clave) ?>" value="<?= e($valor) ?>">
                    <?php endforeach; ?>
                    <button type="submit" class="product-card <?= (int) $producto['stock'] <= 0 ? 'agotado' : '' ?>"
                            style="border:none;text-align:left;cursor:pointer" <?= (int) $producto['stock'] <= 0 ? 'disabled' : '' ?>>
                        <div class="product-img"><span style="font-size:32px"><?= e($producto['emoji']) ?></span></div>
                        <div class="product-body">
                            <div class="product-name"><?= e($producto['nombre']) ?></div>
                            <div class="product-price"><?= format_money($producto['precio']) ?></div>
                            <div class="product-cat-badge"><?= e($producto['subcategoria']) ?></div>
                            <div class="product-stock <?= (int) $producto['stock'] <= 0 ? 'stock-out' : ((int) $producto['stock'] <= 5 ? 'stock-low' : '') ?>">
                                <?= (int) $producto['stock'] <= 0 ? 'Agotado' : 'Disponibles: ' . (int) $producto['stock'] ?>
                            </div>
                        </div>
                    </button>
                </form>
            <?php endforeach; ?>

            <?php if (!$productos): ?>
                <div style="grid-column:1/-1;color:var(--text-muted);padding:24px;text-align:center">Sin resultados</div>
            <?php endif; ?>
        </div>
    </section>

    <aside class="ticket-panel">
        <div class="ticket-header">
            <div>
                <div class="ticket-title">Comanda · Ticket</div>
                <div class="ticket-num">
                    <?= $mesaActual > 0 ? 'Mesa ' . $mesaActual . ' · ' . e($comensal) : 'Mostrador' ?>
                </div>
            </div>
            <form method="post" action="<?= url('pedidos.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="accion" value="vaciar">
                <?php foreach ($contexto as $clave => $valor): ?>
                    <input type="hidden" name="<?= e($clave) ?>" value="<?= e($valor) ?>">
                <?php endforeach; ?>
                <button type="submit" class="btn-ghost" style="font-size:11px">Limpiar</button>
            </form>
        </div>

        <div class="ticket-items">
            <?php if (!$carrito): ?>
                <div class="ticket-empty">
                    <span>Sin productos</span>
                    <span class="text-muted text-xs">Toca un producto para agregar</span>
                </div>
            <?php else: ?>
                <?php foreach ($carrito as $linea): ?>
                    <div class="ticket-item">
                        <div class="qty-control">
                            <form method="post" action="<?= url('pedidos.php') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="accion" value="quitar">
                                <input type="hidden" name="id_producto" value="<?= (int) $linea['id_producto'] ?>">
                                <?php foreach ($contexto as $clave => $valor): ?>
                                    <input type="hidden" name="<?= e($clave) ?>" value="<?= e($valor) ?>">
                                <?php endforeach; ?>
                                <button type="submit" class="qty-btn">−</button>
                            </form>
                            <span class="qty-val"><?= (int) $linea['cantidad'] ?></span>
                            <form method="post" action="<?= url('pedidos.php') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="accion" value="agregar">
                                <input type="hidden" name="id_producto" value="<?= (int) $linea['id_producto'] ?>">
                                <?php foreach ($contexto as $clave => $valor): ?>
                                    <input type="hidden" name="<?= e($clave) ?>" value="<?= e($valor) ?>">
                                <?php endforeach; ?>
                                <button type="submit" class="qty-btn">+</button>
                            </form>
                        </div>

                        <div class="ticket-item-info">
                            <div class="ticket-item-name"><?= e($linea['nombre']) ?></div>
                            <div class="ticket-item-price"><?= format_money($linea['subtotal']) ?></div>
                        </div>

                        <form method="post" action="<?= url('pedidos.php') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id_producto" value="<?= (int) $linea['id_producto'] ?>">
                            <button type="submit" class="btn-ghost" style="font-size:11px;padding:4px 8px">✕</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if ($puedeCobrar): ?>
            <form method="post" action="<?= url('pedidos.php') ?>">
                <?= csrf_field() ?>

                <div class="ticket-note">
                    <textarea name="nota" rows="2" placeholder="Nota: término medio, sin sal..."><?= e(old('nota')) ?></textarea>
                </div>

                <div class="ticket-total">
                    <span>Total</span>
                    <span class="total-amount"><?= format_money($total) ?></span>
                </div>

                <div class="payment-row">
                    <span class="pay-label">Método de pago (solo para cobrar)</span>
                    <div class="pay-options">
                        <?php foreach (RESTAURANT['payment_methods'] as $clave => $etiqueta): ?>
                            <label class="pay-opt">
                                <input type="radio" name="metodo_pago" value="<?= e($clave) ?>" <?= $clave === 'efectivo' ? 'checked' : '' ?>>
                                <span><?= e($etiqueta) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="ticket-actions">
                    <button type="submit" name="accion" value="enviar" class="btn-kitchen" <?= !$carrito ? 'disabled' : '' ?>>Enviar a cocina</button>
                    <button type="submit" name="accion" value="cobrar" class="btn-charge" <?= !$carrito ? 'disabled' : '' ?>>Cobrar · Charge</button>
                </div>
            </form>
        <?php endif; ?>
    </aside>
</div>

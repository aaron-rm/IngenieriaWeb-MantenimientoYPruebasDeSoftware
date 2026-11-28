<h1 class="page-title">Inventario de platos</h1>

<div class="inv-resumen">
    <div class="inv-stat"><span class="inv-stat-num"><?= count($productos) ?></span><span class="inv-stat-lbl">Platos</span></div>
    <div class="inv-stat"><span class="inv-stat-num"><?= (int) $stockTotal ?></span><span class="inv-stat-lbl">Unidades en stock</span></div>
    <div class="inv-stat <?= $bajos > 0 ? 'warn' : '' ?>"><span class="inv-stat-num"><?= (int) $bajos ?></span><span class="inv-stat-lbl">Stock bajo (≤ 5)</span></div>
    <div class="inv-stat <?= $agotados > 0 ? 'danger' : '' ?>"><span class="inv-stat-num"><?= (int) $agotados ?></span><span class="inv-stat-lbl">Agotados</span></div>
</div>

<div class="card inv-nuevo">
    <div class="inv-titulo">+ Agregar plato</div>
    <form method="post" action="<?= url('inventario.php') ?>" class="inv-form-nuevo">
        <?= csrf_field() ?>
        <input type="hidden" name="accion" value="crear">
        <input type="text" name="nombre" placeholder="Nombre del plato" required>
        <input type="number" name="precio" placeholder="Precio" step="0.01" min="0" required style="width:90px">
        <select name="id_subcategoria" required>
            <option value="">-- Subcategoría --</option>
            <?php foreach ($subcategorias as $subcategoria): ?>
                <option value="<?= (int) $subcategoria['id_subcategoria'] ?>"><?= e($subcategoria['categoria'] . ' · ' . $subcategoria['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="emoji" placeholder="Emoji" maxlength="8" style="width:70px">
        <input type="number" name="stock" placeholder="Stock" min="0" value="0" required style="width:80px">
        <label class="inv-check"><input type="checkbox" name="mas_vendido" value="1"> Más vendido</label>
        <button type="submit" class="btn-primary">Agregar</button>
    </form>
</div>

<div class="card inv-tabla-wrap">
    <div class="inv-titulo">Platos disponibles en Pedidos</div>
    <p class="text-xs text-muted" style="margin:0 0 10px">
        Edita los campos y pulsa <strong>Guardar</strong>. Cada plato enviado o cobrado se resta automáticamente del stock.
    </p>

    <div style="overflow-x:auto">
        <table class="inv-tabla">
            <thead>
                <tr>
                    <th>Emoji</th><th>Plato</th><th>Precio</th><th>Subcategoría</th>
                    <th>Stock</th><th>Más vendido</th><th>Estado</th><th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos as $producto): ?>
                    <?php
                    $id = (int) $producto['id_producto'];
                    $estado = (int) $producto['stock'] <= 0 ? 'stock-out' : ((int) $producto['stock'] <= 5 ? 'stock-low' : 'stock-ok');
                    $estadoTexto = (int) $producto['stock'] <= 0 ? 'Agotado' : ((int) $producto['stock'] <= 5 ? 'Stock bajo' : 'Disponible');
                    ?>
                    <tr>
                        <td><input form="editar-<?= $id ?>" type="text" name="emoji" value="<?= e($producto['emoji']) ?>" maxlength="8" style="width:60px"></td>
                        <td><input form="editar-<?= $id ?>" type="text" name="nombre" value="<?= e($producto['nombre']) ?>" required></td>
                        <td><input form="editar-<?= $id ?>" type="number" name="precio" value="<?= number_format((float) $producto['precio'], 2, '.', '') ?>" step="0.01" min="0" required style="width:80px"></td>
                        <td>
                            <select form="editar-<?= $id ?>" name="id_subcategoria" required>
                                <?php foreach ($subcategorias as $subcategoria): ?>
                                    <option value="<?= (int) $subcategoria['id_subcategoria'] ?>" <?= (int) $subcategoria['id_subcategoria'] === (int) $producto['id_subcategoria'] ? 'selected' : '' ?>>
                                        <?= e($subcategoria['categoria'] . ' · ' . $subcategoria['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input form="editar-<?= $id ?>" type="number" name="stock" value="<?= (int) $producto['stock'] ?>" min="0" required style="width:70px"></td>
                        <td style="text-align:center"><input form="editar-<?= $id ?>" type="checkbox" name="mas_vendido" value="1" <?= $producto['mas_vendido'] ? 'checked' : '' ?>></td>
                        <td><span class="inv-badge <?= $estado ?>"><?= $estadoTexto ?></span></td>
                        <td style="white-space:nowrap">
                            <button form="editar-<?= $id ?>" type="submit" class="btn-primary" style="font-size:11px;padding:6px 10px">Guardar</button>
                            <button form="eliminar-<?= $id ?>" type="submit" class="btn-ghost inv-btn-del">Desactivar</button>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$productos): ?>
                    <tr><td colspan="8" style="text-align:center;padding:20px" class="text-muted">No hay platos registrados.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php foreach ($productos as $producto): ?>
        <?php $id = (int) $producto['id_producto']; ?>
        <form id="editar-<?= $id ?>" method="post" action="<?= url('inventario.php') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="accion" value="actualizar">
            <input type="hidden" name="id_producto" value="<?= $id ?>">
        </form>
        <form id="eliminar-<?= $id ?>" method="post" action="<?= url('inventario.php') ?>"
              data-confirm="¿Eliminar el plato <?= e($producto['nombre']) ?>?">
            <?= csrf_field() ?>
            <input type="hidden" name="accion" value="eliminar">
            <input type="hidden" name="id_producto" value="<?= $id ?>">
        </form>
    <?php endforeach; ?>
</div>

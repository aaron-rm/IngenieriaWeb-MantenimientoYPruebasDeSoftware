<div class="secciones-toprow">
    <h1 class="page-title">Secciones</h1>
    <form method="post" action="<?= url('secciones.php') ?>" style="display:flex;gap:8px">
        <?= csrf_field() ?>
        <input type="hidden" name="accion" value="crear_seccion">
        <input type="text" name="nombre" placeholder="Nombre de nueva sección" required
               style="padding:8px 12px;border-radius:6px;border:1px solid var(--input-border)">
        <button type="submit" class="btn-primary">+ Nueva sección</button>
    </form>
</div>

<div class="secciones-grid">
    <?php foreach ($secciones as $seccion): ?>
        <?php
        $idSeccion = (int) $seccion['id_seccion'];
        $claseHeader = $idSeccion === 1 ? 'restaurante' : ($idSeccion === 2 ? 'bar' : 'default');
        ?>
        <div class="seccion-card">
            <div class="seccion-card-header <?= $claseHeader ?>">
                <span class="seccion-name"><?= e($seccion['nombre']) ?></span>
                <span class="seccion-estado"><?= e($seccion['estado']) ?></span>
            </div>

            <div class="seccion-body">
                <div>
                    <div class="sec-sub-label">Categorías</div>
                    <div class="cat-chips">
                        <?php foreach ($categorias[$idSeccion] as $categoria): ?>
                            <div class="cat-chip">
                                <?= e($categoria['nombre']) ?>
                                <form method="post" action="<?= url('secciones.php') ?>" style="display:inline"
                                      data-confirm="¿Eliminar la categoría <?= e($categoria['nombre']) ?>?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="accion" value="eliminar_categoria">
                                    <input type="hidden" name="id_categoria" value="<?= (int) $categoria['id_categoria'] ?>">
                                    <button type="submit" class="btn-chip-remove">×</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <form method="post" action="<?= url('secciones.php') ?>" style="display:flex;gap:6px;margin-top:10px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="crear_categoria">
                        <input type="hidden" name="id_seccion" value="<?= $idSeccion ?>">
                        <input type="text" name="nombre" placeholder="Nueva categoría" required
                               style="font-size:12px;padding:6px 10px;border-radius:20px;border:1px solid var(--card-border)">
                        <button type="submit" class="btn-add-cat">+ Agregar</button>
                    </form>
                </div>

                <hr class="sec-divider">

                <div>
                    <div class="sec-sub-label">Usuarios asignados</div>
                    <div class="user-list">
                        <?php foreach ($usuarios[$idSeccion] as $usuario): ?>
                            <div class="user-item">
                                <div class="user-avatar color-1"><?= e(strtoupper(mb_substr($usuario['nombre'], 0, 1))) ?></div>
                                <div class="user-info">
                                    <div class="user-name"><?= e($usuario['nombre']) ?></div>
                                    <div class="user-role"><?= e(role_label($usuario['rol'])) ?></div>
                                </div>
                                <form method="post" action="<?= url('secciones.php') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="accion" value="quitar_usuario">
                                    <input type="hidden" name="id_usuario" value="<?= (int) $usuario['id_usuario'] ?>">
                                    <button type="submit" class="btn-user-remove">✕</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <form method="post" action="<?= url('secciones.php') ?>" style="display:flex;gap:6px;margin-top:10px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="asignar_usuario">
                        <input type="hidden" name="id_seccion" value="<?= $idSeccion ?>">
                        <select name="id_usuario" required style="font-size:12px;padding:6px 10px;border-radius:6px;border:1px solid var(--card-border)">
                            <option value="">-- Elegir usuario --</option>
                            <?php foreach ($cashiersLibres as $libre): ?>
                                <option value="<?= (int) $libre['id_usuario'] ?>"><?= e($libre['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn-asignar">+ Asignar</button>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

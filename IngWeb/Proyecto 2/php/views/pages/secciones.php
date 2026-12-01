<?php
/**
 * Vista de Secciones (tarjetas de secciones, categorías y usuarios asignados).
 * Variables: $toast, $secciones (cada elemento incluye categorias, usuarios y cashiers_disponibles).
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secciones · MiPedido</title>
    <link rel="stylesheet" href="<?= CSS_URL ?>main.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>layout.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>secciones.css">
</head>
<body>

<?php require __DIR__ . '/../../includes/header.php'; ?>

<main class="main-content" style="min-height:auto">

    <?php if ($toast !== null): ?>
        <div class="alert-box alert-success"><?= htmlspecialchars((string) $toast, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="secciones-toprow">
        <h1 class="page-title">Secciones</h1>
        <form method="post" action="secciones.php" style="display:flex;gap:8px">
            <?= csrf_field() ?>
            <input type="hidden" name="accion" value="nuevaSeccion">
            <input type="text" name="nombre" placeholder="Nombre de nueva seccion" required
                   style="padding:8px 12px;border-radius:6px;border:1px solid var(--input-border)">
            <button type="submit" class="btn-primary">+ Nueva seccion</button>
        </form>
    </div>

    <div class="secciones-grid">
    <?php foreach ($secciones as $rsec):
        $idSeccion = (int) $rsec['id_seccion'];
        // Las secciones 1 y 2 tienen estilos dedicados en secciones.css
        $claseHeader = [1 => 'restaurante', 2 => 'bar'][$idSeccion] ?? 'default';
    ?>
        <div class="seccion-card">
            <div class="seccion-card-header <?= $claseHeader ?>">
                <span class="seccion-name"><?= htmlspecialchars((string) $rsec['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="seccion-estado"><?= htmlspecialchars((string) $rsec['estado'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="seccion-body">

                <div>
                    <div class="sec-sub-label">Categorias</div>
                    <div class="cat-chips">
                    <?php foreach ($rsec['categorias'] as $rcat): ?>
                        <div class="cat-chip">
                            <?= htmlspecialchars((string) $rcat['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            <form method="post" action="secciones.php" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="accion" value="eliminarCategoria">
                                <input type="hidden" name="idCategoria" value="<?= (int) $rcat['id_categoria'] ?>">
                                <button type="submit" class="btn-chip-remove">×</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                    </div>
                    <form method="post" action="secciones.php" style="display:flex;gap:6px;margin-top:10px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="nuevaCategoria">
                        <input type="hidden" name="idSeccion" value="<?= $idSeccion ?>">
                        <input type="text" name="nombre" placeholder="Nueva categoria" required
                               style="font-size:12px;padding:6px 10px;border-radius:20px;border:1px solid var(--card-border)">
                        <button type="submit" class="btn-add-cat">+ Agregar</button>
                    </form>
                </div>

                <hr class="sec-divider">

                <div>
                    <div class="sec-sub-label">Usuarios asignados</div>
                    <div class="user-list">
                    <?php foreach ($rsec['usuarios'] as $rusr): ?>
                        <div class="user-item">
                            <div class="user-avatar color-1"><?= htmlspecialchars(strtoupper(mb_substr((string) $rusr['nombre'], 0, 1)), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="user-info">
                                <div class="user-name"><?= htmlspecialchars((string) $rusr['nombre'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="user-role"><?= htmlspecialchars((string) $rusr['rol'], ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                            <form method="post" action="secciones.php">
                                <?= csrf_field() ?>
                                <input type="hidden" name="accion" value="quitarUsuario">
                                <input type="hidden" name="idUsuario" value="<?= (int) $rusr['id_usuario'] ?>">
                                <button type="submit" class="btn-user-remove">✕</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                    </div>

                    <?php // Cajeros activos fuera de esta sección (sin sección o asignados a otra) ?>
                    <form method="post" action="secciones.php" style="display:flex;gap:6px;margin-top:10px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="asignarUsuario">
                        <input type="hidden" name="idSeccion" value="<?= $idSeccion ?>">
                        <select name="idUsuario" required style="font-size:12px;padding:6px;border-radius:6px;border:1px solid var(--card-border);flex:1">
                            <option value="">-- Elegir usuario --</option>
                            <?php foreach ($rsec['cashiers_disponibles'] as $rlib): ?>
                                <option value="<?= (int) $rlib['id_usuario'] ?>"><?= htmlspecialchars((string) $rlib['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn-asignar">+ Asignar</button>
                    </form>
                </div>

            </div>
        </div>
    <?php endforeach; ?>
    </div>

</main>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>

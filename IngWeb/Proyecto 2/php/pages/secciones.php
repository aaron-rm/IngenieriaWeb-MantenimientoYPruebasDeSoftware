<?php
/**
 * ============================================================
 * secciones.php — Administracion de Secciones, Categorias y Cajeros.
 *
 * Permite crear secciones, agregar o eliminar categorias vacias y
 * asignar o remover usuarios con rol 'cashier' en cada seccion
 * (patron Post/Redirect/Get).
 *
 * Roles: $rolesPermitidos = ['supervisor', 'gerente'].
 * Acciones POST/GET:
 *   - POST accion=nuevaSeccion (nombre): crea una nueva seccion activa.
 *   - POST accion=nuevaCategoria (idSeccion, nombre): agrega categoria a la seccion.
 *   - POST accion=eliminarCategoria (idCategoria): elimina categoria sin subcategorias.
 *   - POST accion=asignarUsuario (idUsuario, idSeccion): asigna un cashier a la seccion.
 *   - POST accion=quitarUsuario (idUsuario): quita la seccion asignada al cashier.
 *   - GET: ninguna.
 * Dependencias de datos.php: crearSeccion(), crearCategoria(), eliminarCategoria(),
 *   asignarSeccion(), listarSecciones(), categoriasDeSeccion(), usuariosDeSeccion(),
 *   cashiersFueraDeSeccion().
 * ============================================================
 */
$rolesPermitidos = ['supervisor', 'gerente'];
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/datos.php';

$accion = $_POST['accion'] ?? null;
$toast = null;

if ($accion !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Crea una nueva seccion en estado activo
        if ($accion === 'nuevaSeccion') {
            $nombre = $_POST['nombre'];
            crearSeccion($nombre);
            $toast = "Seccion \"$nombre\" creada.";

        // Agrega una categoria a la seccion seleccionada
        } elseif ($accion === 'nuevaCategoria') {
            $idSeccion = (int) $_POST['idSeccion'];
            $nombre = $_POST['nombre'];
            crearCategoria($nombre, $idSeccion);
            $toast = "Categoria \"$nombre\" agregada.";

        // Elimina una categoria solo si no tiene subcategorias asociadas
        } elseif ($accion === 'eliminarCategoria') {
            eliminarCategoria((int) $_POST['idCategoria']);
            $toast = 'Categoria eliminada.';

        // Asigna un usuario con rol cashier a la seccion indicada
        } elseif ($accion === 'asignarUsuario') {
            asignarSeccion((int) $_POST['idUsuario'], (int) $_POST['idSeccion']);
            $toast = 'Usuario asignado a la seccion.';

        // Quita la asignacion de seccion del usuario cashier (id_seccion = NULL)
        } elseif ($accion === 'quitarUsuario') {
            asignarSeccion((int) $_POST['idUsuario'], null);
            $toast = 'Usuario removido de la seccion.';
        }
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $toast = 'Error de base de datos. Intenta de nuevo.';
    } catch (Exception $ex) {
        $toast = 'Error: ' . $ex->getMessage();
    }
    $_SESSION['toastSecciones'] = $toast;
    header('Location: secciones.php');
    exit;
}

if ($toast === null) {
    $toast = $_SESSION['toastSecciones'] ?? null;
    unset($_SESSION['toastSecciones']);
}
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

<?php require __DIR__ . '/../includes/header.php'; ?>

<main class="main-content" style="min-height:auto">

    <?php if ($toast !== null): ?>
        <div class="alert-box alert-success"><?= htmlspecialchars($toast) ?></div>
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
    <?php
        foreach (listarSecciones() as $rsec):
            $idSeccion = (int) $rsec['id_seccion'];
            $claseHeader = $idSeccion === 1 ? 'restaurante' : ($idSeccion === 2 ? 'bar' : 'default');
    ?>
        <div class="seccion-card">
            <div class="seccion-card-header <?= $claseHeader ?>">
                <span class="seccion-name"><?= htmlspecialchars($rsec['nombre']) ?></span>
                <span class="seccion-estado"><?= htmlspecialchars($rsec['estado']) ?></span>
            </div>
            <div class="seccion-body">

                <div>
                    <div class="sec-sub-label">Categorias</div>
                    <div class="cat-chips">
                    <?php
                        foreach (categoriasDeSeccion($idSeccion) as $rcat):
                    ?>
                        <div class="cat-chip">
                            <?= htmlspecialchars($rcat['nombre']) ?>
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
                    <?php
                        foreach (usuariosDeSeccion($idSeccion) as $rusr):
                    ?>
                        <div class="user-item">
                            <div class="user-avatar color-1"><?= htmlspecialchars(strtoupper(mb_substr($rusr['nombre'], 0, 1))) ?></div>
                            <div class="user-info">
                                <div class="user-name"><?= htmlspecialchars($rusr['nombre']) ?></div>
                                <div class="user-role"><?= htmlspecialchars($rusr['rol']) ?></div>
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

                    <!-- Asignar un usuario libre (sin seccion) a esta seccion -->
                    <form method="post" action="secciones.php" style="display:flex;gap:6px;margin-top:10px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="asignarUsuario">
                        <input type="hidden" name="idSeccion" value="<?= $idSeccion ?>">
                        <select name="idUsuario" required style="font-size:12px;padding:6px;border-radius:6px;border:1px solid var(--card-border);flex:1">
                            <option value="">-- Elegir usuario --</option>
                            <?php
                                foreach (cashiersFueraDeSeccion($idSeccion) as $rlib):
                            ?>
                                <option value="<?= (int) $rlib['id_usuario'] ?>"><?= htmlspecialchars($rlib['nombre']) ?></option>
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

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>

<?php
/**
 * inventario.php — Administración del catálogo de platos, precios y stock.
 * Roles: $rolesPermitidos = ['supervisor', 'gerente'].
 * Acciones POST: crear, actualizar, cambiarActivo. GET: ninguna.
 */
$rolesPermitidos = ['supervisor', 'gerente'];
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/datos.php';

// Descarta valores no escalares (p. ej. arreglos) para evitar errores de tipo al leer POST
function leerCampoPost(string $clave): string
{
    $valor = $_POST[$clave] ?? '';
    return is_scalar($valor) ? (string) $valor : '';
}

// Valida el ID de producto antes de delegar a datos.php para un error claro si falta
function leerIdProductoPost(): int
{
    $id = filter_var(leerCampoPost('id_producto'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        throw new RuntimeException('Producto no valido.');
    }
    return (int) $id;
}

// Agrupa los campos del formulario de plato; el checkbox ausente equivale a 0
function leerDatosProductoPost(): array
{
    return [
        'nombre'          => leerCampoPost('nombre'),
        'precio'          => leerCampoPost('precio'),
        'stock'           => leerCampoPost('stock'),
        'id_subcategoria' => leerCampoPost('id_subcategoria'),
        'emoji'           => leerCampoPost('emoji'),
        'mas_vendido'     => isset($_POST['mas_vendido']) ? 1 : 0,
    ];
}

// Comparte el mismo listado de opciones entre el alta y la edición en tabla
function renderOpcionesSubcategoria(array $subcategorias, ?int $seleccionada = null): void
{
    foreach ($subcategorias as $sub) {
        $idSub = (int) $sub['id_subcategoria'];
        $sel   = ($seleccionada !== null && $idSub === $seleccionada) ? 'selected' : '';
        $texto = htmlspecialchars($sub['seccion'] . ' · ' . $sub['categoria'] . ' · ' . $sub['nombre'], ENT_QUOTES, 'UTF-8');
        echo "<option value=\"{$idSub}\" {$sel}>{$texto}</option>\n";
    }
}

$accion = $_POST['accion'] ?? null;

if ($accion !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $toastTipo = 'success';
    try {
        switch ($accion) {
            case 'crear':
                crearProducto(leerDatosProductoPost());
                $toast = 'Plato agregado al inventario.';
                break;

            case 'actualizar':
                actualizarProducto(leerIdProductoPost(), leerDatosProductoPost());
                $toast = 'Plato actualizado.';
                break;

            case 'cambiarActivo':
                $nuevoEstado = (leerCampoPost('activo') === '1');
                cambiarActivoProducto(leerIdProductoPost(), $nuevoEstado);
                $toast = $nuevoEstado
                    ? 'Plato activado: ya aparece en Ordenes.'
                    : 'Plato desactivado: ya no aparece en Ordenes.';
                break;

            default:
                throw new RuntimeException('Accion no valida.');
        }
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $toast     = 'Error de base de datos. Intenta de nuevo.';
        $toastTipo = 'error';
    } catch (Exception $ex) {
        $toast     = 'Error: ' . $ex->getMessage();
        $toastTipo = 'error';
    }

    // Patrón Post/Redirect/Get para evitar reenvíos al recargar la página
    $_SESSION['toastInventario']     = $toast;
    $_SESSION['toastInventarioTipo'] = $toastTipo;
    header('Location: inventario.php');
    exit;
}

$toast     = $_SESSION['toastInventario'] ?? null;
$toastTipo = $_SESSION['toastInventarioTipo'] ?? 'success';
unset($_SESSION['toastInventario'], $_SESSION['toastInventarioTipo']);

$productos     = listarInventario();
$subcategorias = listarSubcategorias();

$activos    = 0;
$stockTotal = 0;
$bajos      = 0;
$agotados   = 0;

foreach ($productos as $prod) {
    $stockItem   = (int) $prod['stock'];
    $stockTotal += $stockItem;
    if ((int) $prod['activo'] === 1) {
        $activos++;
    }
    if ($stockItem <= 0) {
        $agotados++;
    } elseif ($stockItem <= 5) {
        $bajos++;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario · MiPedido</title>
    <link rel="stylesheet" href="<?= CSS_URL ?>main.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>layout.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>inventario.css">
</head>
<body>

<?php require __DIR__ . '/../includes/header.php'; ?>

<main class="main-content" style="min-height:auto">

    <?php if ($toast !== null): ?>
        <div class="alert-box <?= ($toastTipo === 'error') ? 'alert-error' : 'alert-success' ?>">
            <?= htmlspecialchars((string) $toast, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="inv-header">
        <div>
            <h1 class="page-title">Inventario de platos</h1>
            <p class="page-subtitle">Gestiona el catalogo, existencias y disponibilidad en pedidos</p>
        </div>
    </div>

    <div class="inv-resumen">
        <div class="inv-stat">
            <span class="inv-stat-num"><?= count($productos) ?></span>
            <span class="inv-stat-lbl">Platos totales</span>
        </div>
        <div class="inv-stat">
            <span class="inv-stat-num"><?= $activos ?></span>
            <span class="inv-stat-lbl">Activos en menu</span>
        </div>
        <div class="inv-stat">
            <span class="inv-stat-num"><?= $stockTotal ?></span>
            <span class="inv-stat-lbl">Unidades en stock</span>
        </div>
        <div class="inv-stat <?= $bajos > 0 ? 'warn' : '' ?>">
            <span class="inv-stat-num"><?= $bajos ?></span>
            <span class="inv-stat-lbl">Stock bajo (≤ 5)</span>
        </div>
        <div class="inv-stat <?= $agotados > 0 ? 'danger' : '' ?>">
            <span class="inv-stat-num"><?= $agotados ?></span>
            <span class="inv-stat-lbl">Agotados</span>
        </div>
    </div>

    <div class="card inv-nuevo">
        <div class="inv-titulo">+ Agregar plato</div>
        <form method="post" action="inventario.php" class="inv-form-nuevo">
            <?= csrf_field() ?>
            <input type="hidden" name="accion" value="crear">
            <input type="text" name="nombre" class="inv-input-nombre" placeholder="Nombre del plato" maxlength="120" required>
            <input type="number" name="precio" class="inv-input-precio" placeholder="Precio" step="0.01" min="0.01" required>
            <select name="id_subcategoria" required>
                <option value="">-- Subcategoria --</option>
                <?php renderOpcionesSubcategoria($subcategorias); ?>
            </select>
            <input type="text" name="emoji" class="inv-input-emoji" placeholder="Emoji" maxlength="16">
            <input type="number" name="stock" class="inv-input-stock" placeholder="Stock" min="0" step="1" value="0" required>
            <label class="inv-check">
                <input type="checkbox" name="mas_vendido" value="1"> Mas vendido
            </label>
            <button type="submit" class="btn-primary">Agregar</button>
        </form>
    </div>

    <div class="card inv-tabla-wrap">
        <div class="inv-titulo">Catalogo e inventario</div>
        <p class="inv-subtitulo">
            Edita los campos y pulsa <strong>Guardar</strong>. Cada pedido enviado o cobrado descuenta automaticamente el stock.
        </p>

        <div class="inv-table-scroll">
            <table class="inv-tabla">
                <thead>
                    <tr>
                        <th>Emoji</th>
                        <th>Plato</th>
                        <th>Seccion</th>
                        <th>Categoria</th>
                        <th>Subcategoria</th>
                        <th>Precio</th>
                        <th>Stock</th>
                        <th>Mas vendido</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($productos)): ?>
                    <tr>
                        <td colspan="10" class="text-muted" style="text-align:center;padding:24px">No hay platos registrados.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($productos as $producto):
                        $id       = (int) $producto['id_producto'];
                        $stockVal = (int) $producto['stock'];
                        $esActivo = ((int) $producto['activo'] === 1);
                        $clsStock = $stockVal <= 0 ? 'stock-out' : ($stockVal <= 5 ? 'stock-low' : 'stock-ok');
                        $txtStock = $stockVal <= 0 ? 'Agotado' : ($stockVal <= 5 ? 'Bajo' : 'OK');
                    ?>
                        <tr class="<?= $esActivo ? '' : 'inv-row-inactiva' ?>">
                            <td>
                                <input form="editar-<?= $id ?>" type="text" name="emoji" class="inv-input-emoji"
                                       value="<?= htmlspecialchars((string) $producto['emoji'], ENT_QUOTES, 'UTF-8') ?>" maxlength="16">
                            </td>
                            <td>
                                <input form="editar-<?= $id ?>" type="text" name="nombre" class="inv-input-nombre"
                                       value="<?= htmlspecialchars((string) $producto['nombre'], ENT_QUOTES, 'UTF-8') ?>" maxlength="120" required>
                            </td>
                            <td><?= htmlspecialchars((string) $producto['seccion'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $producto['categoria'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <select form="editar-<?= $id ?>" name="id_subcategoria" required>
                                    <?php renderOpcionesSubcategoria($subcategorias, (int) $producto['id_subcategoria']); ?>
                                </select>
                            </td>
                            <td>
                                <input form="editar-<?= $id ?>" type="number" name="precio" class="inv-input-precio"
                                       value="<?= htmlspecialchars(number_format((float) $producto['precio'], 2, '.', ''), ENT_QUOTES, 'UTF-8') ?>"
                                       step="0.01" min="0.01" required>
                            </td>
                            <td>
                                <div class="inv-stock-celda">
                                    <input form="editar-<?= $id ?>" type="number" name="stock" class="inv-input-stock"
                                           value="<?= $stockVal ?>" min="0" step="1" required>
                                    <span class="inv-badge <?= $clsStock ?>"><?= htmlspecialchars($txtStock, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </td>
                            <td style="text-align:center">
                                <input form="editar-<?= $id ?>" type="checkbox" name="mas_vendido" value="1"
                                       <?= !empty($producto['mas_vendido']) ? 'checked' : '' ?>>
                            </td>
                            <td>
                                <span class="inv-badge <?= $esActivo ? 'activo-si' : 'activo-no' ?>">
                                    <?= $esActivo ? 'Activo' : 'Inactivo' ?>
                                </span>
                            </td>
                            <td>
                                <div class="inv-acciones">
                                    <button form="editar-<?= $id ?>" type="submit" class="btn-primary inv-btn-save">Guardar</button>
                                    <button form="estado-<?= $id ?>" type="submit"
                                            class="btn-ghost <?= $esActivo ? 'inv-btn-del' : 'inv-btn-act' ?>">
                                        <?= $esActivo ? 'Desactivar' : 'Activar' ?>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php // HTML no permite <form> envolviendo <tr>; cada control usa el atributo form="id" ?>
        <?php foreach ($productos as $producto):
            $id       = (int) $producto['id_producto'];
            $esActivo = ((int) $producto['activo'] === 1);
        ?>
            <form id="editar-<?= $id ?>" method="post" action="inventario.php">
                <?= csrf_field() ?>
                <input type="hidden" name="accion" value="actualizar">
                <input type="hidden" name="id_producto" value="<?= $id ?>">
            </form>
            <form id="estado-<?= $id ?>" method="post" action="inventario.php">
                <?= csrf_field() ?>
                <input type="hidden" name="accion" value="cambiarActivo">
                <input type="hidden" name="id_producto" value="<?= $id ?>">
                <input type="hidden" name="activo" value="<?= $esActivo ? '0' : '1' ?>">
            </form>
        <?php endforeach; ?>
    </div>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>

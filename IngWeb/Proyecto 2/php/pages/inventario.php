<?php
/**
 * Controlador de Inventario de platos (administración del catálogo, precios y stock).
 * Roles: supervisor, gerente. Acciones POST: crear, actualizar, cambiarActivo. GET: ninguna.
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

require __DIR__ . '/../views/pages/inventario.php';

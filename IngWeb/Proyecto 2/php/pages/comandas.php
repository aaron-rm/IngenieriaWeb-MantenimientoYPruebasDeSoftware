<?php
/**
 * Controlador de Comandas (pantalla de cocina KDS).
 * Roles: comandas, cashier, supervisor, gerente. Acciones POST: togglePreparado, setEstado.
 */
$rolesPermitidos = ['comandas', 'cashier', 'supervisor', 'gerente'];
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/datos.php';

// Procesamos cambios de estado por POST y redirigimos (PRG) para que el meta-refresh no reenvíe formularios
$accion = $_POST['accion'] ?? null;
if ($accion !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($accion === 'togglePreparado') {
            alternarPreparado((int) ($_POST['idDetalle'] ?? 0));

        } elseif ($accion === 'setEstado') {
            $idPedido    = (int) ($_POST['idPedido'] ?? 0);
            $nuevoEstado = $_POST['estado'] ?? null;
            if ($idPedido <= 0 || !in_array($nuevoEstado, ['en_preparacion', 'listo'], true)) {
                throw new RuntimeException('Estado de comanda no valido.');
            }

            // Al marcar la comanda como lista, marcamos también todos sus platos como preparados
            if (actualizarEstadoCocina($idPedido, $nuevoEstado) && $nuevoEstado === 'listo') {
                marcarTodoPreparado($idPedido);
            }
        }
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $_SESSION['toastComandas'] = 'Error de base de datos. Intenta de nuevo.';
    } catch (Exception $ex) {
        $_SESSION['toastComandas'] = 'Error: ' . $ex->getMessage();
    }
    header('Location: comandas.php');
    exit;
}

$toast = $_SESSION['toastComandas'] ?? null;
unset($_SESSION['toastComandas']);

// Mostramos comandas activas de la más antigua a la más nueva por orden de llegada
$pedidosRaw = pedidosPorEstado(['pendiente', 'en_preparacion']);
$pedidos    = [];
foreach ($pedidosRaw as $rped) {
    $idPedido  = (int) $rped['id_pedido'];
    $detalles  = detallesDePedido($idPedido);
    // Si todos los platos individuales están tachados, destacamos el botón para sacar la comanda de la fila
    $todoListo = !empty($detalles);
    foreach ($detalles as $d) {
        if (!$d['preparado']) {
            $todoListo = false;
            break;
        }
    }
    $rped['detalles']   = $detalles;
    $rped['todo_listo'] = $todoListo;
    $rped['origen_txt'] = ($rped['origen'] === 'mesa')
        ? ('Mesa ' . $rped['id_mesa'] . ' · ' . $rped['comensal'])
        : 'Rapido';
    $pedidos[] = $rped;
}

require __DIR__ . '/../views/pages/comandas.php';

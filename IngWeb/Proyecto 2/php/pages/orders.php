<?php
/**
 * Controlador de Órdenes (pedido rápido, mesas por comensal y cobro en caja).
 * Roles: cashier, supervisor, gerente. Acciones POST: addRapido, qtyRapido, clearRapido, enviarRapido, cobrarRapido, cobrarListo, addComensal, addMesaProducto, qtyMesa, enviarMesa, cobrarMesa.
 */
$rolesPermitidos = ['cashier', 'supervisor', 'gerente'];
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/datos.php';

$idUsuario = $_SESSION['idUsuario'] ?? null;
// Gerente o supervisor sin sección asignada operan por defecto en Restaurante (1)
$idSeccion = $_SESSION['idSeccion'] ?? 1;

$carritoRapido     = $_SESSION['carritoRapido'] ?? [];
$carritosMesa      = $_SESSION['carritosMesa'] ?? [];
$comensalesPorMesa = $_SESSION['comensalesPorMesa'] ?? [];

// Procesamos POST con patrón Post/Redirect/Get para evitar reenvíos al refrescar
$accion = $_POST['accion'] ?? null;
if ($accion !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $mesaIdCtx   = $_POST['idMesa'] ?? null;
    $comensalCtx = $_POST['comensal'] ?? null;
    $toast       = null;

    try {
        if ($accion === 'addRapido') {
            $idProd = (int) $_POST['idProducto'];
            $carritoRapido[$idProd] = ($carritoRapido[$idProd] ?? 0) + 1;

        } elseif ($accion === 'qtyRapido') {
            $idProd = (int) $_POST['idProducto'];
            $nueva  = ($carritoRapido[$idProd] ?? 0) + (int) $_POST['delta'];
            if ($nueva <= 0) unset($carritoRapido[$idProd]);
            else $carritoRapido[$idProd] = $nueva;

        } elseif ($accion === 'clearRapido') {
            $carritoRapido = [];

        } elseif ($accion === 'enviarRapido' || $accion === 'cobrarRapido') {
            if (!empty($carritoRapido)) {
                $esCobro    = ($accion === 'cobrarRapido');
                $metodoPago = $_POST['metodoPago'] ?? null;
                $nota       = trim((string) ($_POST['nota'] ?? ''));

                // Validamos el pago antes de insertar para no dejar pedidos huérfanos si falla
                if ($esCobro) validarMetodoPago($metodoPago);

                // Recalculamos con precios de BD para no confiar en datos del navegador
                $total = calcularTotal($carritoRapido);
                $idPedidoNuevo = crearPedido([
                    'origen'      => 'rapido',
                    'id_usuario'  => $idUsuario,
                    'id_seccion'  => $idSeccion,
                    'estado'      => 'pendiente',
                    'nota'        => ($nota !== '') ? $nota : null,
                    'metodo_pago' => null,
                    'total'       => $total,
                    'cobrado'     => 0,
                ], $carritoRapido);

                if ($esCobro) {
                    $idFactura = crearFactura($idPedidoNuevo, $total, $metodoPago, (int) $idSeccion);
                }

                $carritoRapido = [];
                $toast = $esCobro
                    ? "Cobrado correctamente. Factura #$idFactura"
                    : "Comanda #$idPedidoNuevo enviada a cocina";
            }

        } elseif ($accion === 'cobrarListo') {
            // Cierra el ciclo cocina -> caja cobrando un pedido que cocina ya marcó "listo"
            $idPedidoListo   = (int) ($_POST['idPedido'] ?? 0);
            $metodoPagoListo = $_POST['metodoPago'] ?? null;
            validarMetodoPago($metodoPagoListo);
            crearFactura($idPedidoListo, 0.0, $metodoPagoListo, (int) $idSeccion, true);
            $toast = "Pedido #$idPedidoListo cobrado. Factura generada.";

        } elseif ($accion === 'addComensal') {
            $idMesa = (int) $_POST['idMesa'];
            $lista  = $comensalesPorMesa[$idMesa] ?? ['C1'];
            $nuevoComensal = 'C' . (count($lista) + 1);
            $lista[] = $nuevoComensal;
            $comensalesPorMesa[$idMesa] = $lista;
            $comensalCtx = $nuevoComensal; // Saltamos directo a la cuenta recién creada

        } elseif ($accion === 'addMesaProducto') {
            $idMesa   = (int) $_POST['idMesa'];
            $comensal = $_POST['comensal'];
            $idProd   = (int) $_POST['idProducto'];
            $clave    = $idMesa . '_' . $comensal;
            $carritosMesa[$clave][$idProd] = ($carritosMesa[$clave][$idProd] ?? 0) + 1;
            cambiarEstadoMesa($idMesa, 'ocupada');

        } elseif ($accion === 'qtyMesa') {
            $idMesa   = (int) $_POST['idMesa'];
            $comensal = $_POST['comensal'];
            $idProd   = (int) $_POST['idProducto'];
            $clave    = $idMesa . '_' . $comensal;
            $nueva    = ($carritosMesa[$clave][$idProd] ?? 0) + (int) $_POST['delta'];
            if ($nueva <= 0) unset($carritosMesa[$clave][$idProd]);
            else $carritosMesa[$clave][$idProd] = $nueva;

        } elseif ($accion === 'enviarMesa' || $accion === 'cobrarMesa') {
            $idMesa   = (int) $_POST['idMesa'];
            $comensal = $_POST['comensal'];
            $clave    = $idMesa . '_' . $comensal;
            $carritoC = $carritosMesa[$clave] ?? [];

            if (!empty($carritoC)) {
                $esCobro    = ($accion === 'cobrarMesa');
                $metodoPago = $_POST['metodoPago'] ?? null;

                if ($esCobro) validarMetodoPago($metodoPago);

                $total = calcularTotal($carritoC);
                $idPedidoNuevo = crearPedido([
                    'origen'      => 'mesa',
                    'id_mesa'     => $idMesa,
                    'comensal'    => $comensal,
                    'id_usuario'  => $idUsuario,
                    'id_seccion'  => $idSeccion,
                    'estado'      => 'pendiente',
                    'metodo_pago' => null,
                    'total'       => $total,
                    'cobrado'     => 0,
                ], $carritoC);

                if ($esCobro) {
                    $idFactura = crearFactura($idPedidoNuevo, $total, $metodoPago, (int) $idSeccion);
                    unset($carritosMesa[$clave]);

                    if (isset($comensalesPorMesa[$idMesa])) {
                        $comensalesPorMesa[$idMesa] = array_values(array_diff($comensalesPorMesa[$idMesa], [$comensal]));
                    }

                    // Si ya no quedan comensales activos en la mesa, la liberamos y volvemos al salón
                    if (empty($comensalesPorMesa[$idMesa])) {
                        cambiarEstadoMesa($idMesa, 'libre');
                        $mesaIdCtx   = null;
                        $comensalCtx = null;
                    } else {
                        $comensalCtx = $comensalesPorMesa[$idMesa][0];
                    }
                } else {
                    $carritosMesa[$clave] = [];
                }

                $toast = $esCobro
                    ? "Comensal $comensal cobrado. Factura #$idFactura"
                    : "Comanda #$idPedidoNuevo (Mesa $idMesa · $comensal) enviada a cocina";
            }
        }
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $toast = 'Error de base de datos. Intenta de nuevo.';
    } catch (Exception $ex) {
        $toast = 'Error al procesar la accion: ' . $ex->getMessage();
    }

    $_SESSION['carritoRapido']     = $carritoRapido;
    $_SESSION['carritosMesa']      = $carritosMesa;
    $_SESSION['comensalesPorMesa'] = $comensalesPorMesa;
    $_SESSION['toastOrders']       = $toast;

    // Conservamos vista, mesa y comensal en la URL para volver a la misma pantalla tras el POST
    $redirectUrl = 'orders.php';
    $vistaParam  = $_POST['vista'] ?? null;
    if ($vistaParam !== null) {
        $redirectUrl .= '?vista=' . urlencode($vistaParam);
        if ($vistaParam === 'mesas' && $mesaIdCtx !== null) {
            $redirectUrl .= '&mesaId=' . urlencode($mesaIdCtx);
            if ($comensalCtx !== null) $redirectUrl .= '&comensal=' . urlencode($comensalCtx);
        }
    }
    header('Location: ' . $redirectUrl);
    exit;
}

$toast = $_SESSION['toastOrders'] ?? null;
unset($_SESSION['toastOrders']);

$vista     = (isset($_GET['vista']) && is_string($_GET['vista'])) ? $_GET['vista'] : 'rapido';
$catFiltro = (isset($_GET['cat']) && is_string($_GET['cat'])) ? $_GET['cat'] : null;
$q         = (isset($_GET['q']) && is_string($_GET['q'])) ? $_GET['q'] : null;
$mesaSel   = isset($_GET['mesaId']) ? (int) $_GET['mesaId'] : -1;
$comensalSel = (isset($_GET['comensal']) && is_string($_GET['comensal']) && $_GET['comensal'] !== '') ? $_GET['comensal'] : 'C1';
$catMesa   = (isset($_GET['catMesa']) && is_string($_GET['catMesa'])) ? $_GET['catMesa'] : null;
$qMesa     = (isset($_GET['qMesa']) && is_string($_GET['qMesa'])) ? $_GET['qMesa'] : null;

$esSalon = ($vista === 'mesas' && $mesaSel === -1);
$esMesa  = ($vista === 'mesas');
$listos  = ($vista === 'rapido') ? pedidosListosSinCobrar((int) $idSeccion) : [];

$mesas         = [];
$productos     = [];
$masVendidos   = [];
$categorias    = [];
$accionAdd     = $esMesa ? 'addMesaProducto' : 'addRapido';
$catActual     = $esMesa ? $catMesa : $catFiltro;
$qActual       = $esMesa ? $qMesa : $q;
$paramCat      = $esMesa ? 'catMesa' : 'cat';
$paramQ        = $esMesa ? 'qMesa' : 'q';
$urlBaseCat    = $esMesa
    ? 'orders.php?vista=mesas&mesaId=' . $mesaSel . '&comensal=' . urlencode($comensalSel)
    : 'orders.php?vista=rapido';
$seccionNombre = $_SESSION['seccionNombre'] ?? '';

$itemsRapido = [];
$totalRapido = 0.0;
$comensales  = [];
$itemsMesa   = [];
$totalMesa   = 0.0;

if ($esSalon) {
    $mesas = listarMesas();
} else {
    $productos   = buscarProductos(($catActual !== null && $catActual !== '') ? (int) $catActual : null, $qActual);
    $masVendidos = productosMasVendidos();
    $categorias  = categoriasOrdenadas((int) $idSeccion);

    if (!$esMesa) {
        foreach ($carritoRapido as $idProd => $cant) {
            $prod = productoPorId((int) $idProd);
            if (!$prod) continue;
            $subtotal      = $prod['precio'] * $cant;
            $totalRapido  += $subtotal;
            $itemsRapido[] = [
                'id_producto' => (int) $idProd,
                'nombre'      => $prod['nombre'],
                'subtotal'    => $subtotal,
            ];
        }
    } else {
        $comensales = $comensalesPorMesa[$mesaSel] ?? ['C1'];
        $carritoSel = $carritosMesa[$mesaSel . '_' . $comensalSel] ?? [];
        foreach ($carritoSel as $idProd => $cant) {
            $prod = productoPorId((int) $idProd);
            if (!$prod) continue;
            $subtotal    = $prod['precio'] * $cant;
            $totalMesa  += $subtotal;
            $itemsMesa[] = [
                'id_producto' => (int) $idProd,
                'nombre'      => $prod['nombre'],
                'subtotal'    => $subtotal,
            ];
        }
    }
}

require __DIR__ . '/../views/pages/orders.php';

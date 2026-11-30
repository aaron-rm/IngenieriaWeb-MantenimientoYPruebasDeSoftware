<?php
/**
 * orders.php — Toma de pedidos (Pedido rápido y Mesas por comensal) y cobro en caja.
 * Roles: cashier, supervisor, gerente.
 * Acciones POST: addRapido, qtyRapido, clearRapido, enviarRapido, cobrarRapido,
 *   cobrarListo, addComensal, addMesaProducto, qtyMesa, enviarMesa, cobrarMesa.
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

// Imprime los campos ocultos de contexto (vista y, en modo mesa, idMesa + comensal) para reutilizar plantillas
function renderHiddenCtx(string $vista, int $mesaSel = -1, string $comensalSel = ''): void {
    echo '<input type="hidden" name="vista" value="' . htmlspecialchars($vista) . '">';
    if ($vista === 'mesas') {
        echo '<input type="hidden" name="idMesa" value="' . $mesaSel . '">';
        echo '<input type="hidden" name="comensal" value="' . htmlspecialchars($comensalSel) . '">';
    }
}

// Renderiza las líneas del carrito con botones −/+ y devuelve el monto total calculado
function renderTicketItems(array $carrito, string $accionQty, string $vista, int $mesaSel = -1, string $comensalSel = ''): float {
    if (empty($carrito)) {
        echo '<div class="ticket-empty"><span>Sin productos</span><span class="text-muted text-xs">Toca un producto para agregar</span></div>';
        return 0.0;
    }
    $total = 0.0;
    foreach ($carrito as $idProd => $cant) {
        $prod = productoPorId((int) $idProd);
        if (!$prod) continue;
        $subtotal = $prod['precio'] * $cant;
        $total += $subtotal;
        ?>
        <div class="ticket-item">
            <div class="qty-control">
                <?php foreach ([-1 => '−', 1 => '+'] as $delta => $simbolo): ?>
                <form method="post" action="orders.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="accion" value="<?= htmlspecialchars($accionQty) ?>">
                    <?php renderHiddenCtx($vista, $mesaSel, $comensalSel); ?>
                    <input type="hidden" name="idProducto" value="<?= (int) $idProd ?>">
                    <input type="hidden" name="delta" value="<?= $delta ?>">
                    <button type="submit" class="qty-btn"><?= $simbolo ?></button>
                </form>
                <?php endforeach; ?>
            </div>
            <div class="ticket-item-info">
                <div class="ticket-item-name"><?= htmlspecialchars($prod['nombre']) ?></div>
                <div class="ticket-item-price">$<?= number_format($subtotal, 2) ?></div>
            </div>
        </div>
        <?php
    }
    return $total;
}

// Renderiza el selector de método de pago compartido entre pedido rápido y cuenta de mesa
function renderMetodoPagoRadios(): void { ?>
    <div class="payment-row">
        <span class="pay-label">Metodo de pago (solo para Cobrar)</span>
        <div class="pay-options">
            <label class="pay-opt"><input type="radio" name="metodoPago" value="efectivo" checked><span>Efectivo</span></label>
            <label class="pay-opt"><input type="radio" name="metodoPago" value="yappy"><span>Yappy</span></label>
            <label class="pay-opt"><input type="radio" name="metodoPago" value="tarjeta"><span>Tarjeta</span></label>
        </div>
    </div>
<?php }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ordenes · MiPedido</title>
    <link rel="stylesheet" href="<?= CSS_URL ?>main.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>layout.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>orders.css">
</head>
<body>

<?php require __DIR__ . '/../includes/header.php'; ?>

<main class="main-content" style="min-height:auto">

    <?php if ($toast !== null): ?>
        <div class="alert-box alert-success">✅ <?= htmlspecialchars($toast) ?></div>
    <?php endif; ?>

    <div class="view-tabs">
        <a class="view-tab <?= ($vista === 'rapido') ? 'active' : '' ?>" href="orders.php?vista=rapido">⚡ Pedido rapido</a>
        <a class="view-tab <?= ($vista === 'mesas') ? 'active' : '' ?>" href="orders.php?vista=mesas">⬛ Mesas · Tables</a>
    </div>

    <?php if ($vista === 'rapido'): ?>
    <?php $listos = pedidosListosSinCobrar((int) $idSeccion); ?>
    <div class="card" style="margin-bottom:16px">
        <div class="page-subtitle" style="margin-bottom:8px;font-weight:700">🔔 Listos en cocina · esperando cobro</div>
        <div style="display:flex;flex-wrap:wrap;gap:10px">
        <?php if (empty($listos)): ?>
            <span class="text-muted text-xs">No hay pedidos listos pendientes de cobro.</span>
        <?php else: foreach ($listos as $rl):
            $origenLbl = ($rl['origen'] === 'mesa') ? ('Mesa ' . $rl['id_mesa'] . ' · ' . $rl['comensal']) : 'Pedido rapido';
        ?>
            <form method="post" action="orders.php" style="display:flex;align-items:center;gap:8px;background:var(--content-bg);border:1px solid var(--card-border);border-radius:8px;padding:8px 12px">
                <?= csrf_field() ?>
                <input type="hidden" name="accion" value="cobrarListo">
                <input type="hidden" name="vista" value="rapido">
                <input type="hidden" name="idPedido" value="<?= (int) $rl['id_pedido'] ?>">
                <span style="font-size:12px;font-weight:700">#<?= (int) $rl['id_pedido'] ?> · <?= htmlspecialchars($origenLbl) ?> · $<?= number_format($rl['total'], 2) ?></span>
                <select name="metodoPago" style="font-size:11px;padding:4px;border-radius:4px">
                    <option value="efectivo">Efectivo</option>
                    <option value="yappy">Yappy</option>
                    <option value="tarjeta">Tarjeta</option>
                </select>
                <button type="submit" class="btn-primary" style="font-size:11px;padding:6px 10px">Cobrar</button>
            </form>
        <?php endforeach; endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($vista === 'mesas' && $mesaSel === -1): ?>
    <!-- Vista de salón: selección de mesa antes de abrir la cuenta por comensal -->
    <div class="tables-layout">
        <section class="tables-section">
            <div class="tables-container">
                <div class="tables-toprow">
                    <span class="tables-title">Salon · Mesas</span>
                    <div class="legend-row">
                        <span class="legend-item"><span class="table-dot free"></span> Libre</span>
                        <span class="legend-item"><span class="table-dot busy"></span> Ocupada</span>
                    </div>
                </div>
                <div class="tables-grid">
                <?php foreach (listarMesas() as $rm):
                    $ocupada = ($rm['estado'] === 'ocupada');
                ?>
                    <a href="orders.php?vista=mesas&mesaId=<?= (int) $rm['id_mesa'] ?>&comensal=C1" class="table-card <?= $ocupada ? 'busy' : '' ?>" style="text-decoration:none">
                        <div class="table-num"><?= (int) $rm['numero'] ?></div>
                        <div class="table-status"><?= $ocupada ? 'Ocupada' : 'Libre' ?></div>
                    </a>
                <?php endforeach; ?>
                </div>
            </div>
        </section>

        <aside class="mesa-detail">
            <div class="mesa-placeholder">Selecciona una mesa</div>
        </aside>
    </div>

    <?php else:
        // Unificamos el catálogo para Pedido rápido y Mesa seleccionada parametrizando acción y filtros
        $esMesa      = ($vista === 'mesas');
        $accionAdd   = $esMesa ? 'addMesaProducto' : 'addRapido';
        $catActual   = $esMesa ? $catMesa : $catFiltro;
        $qActual     = $esMesa ? $qMesa : $q;
        $paramCat    = $esMesa ? 'catMesa' : 'cat';
        $paramQ      = $esMesa ? 'qMesa' : 'q';
        $urlBaseCat  = $esMesa
            ? 'orders.php?vista=mesas&mesaId=' . $mesaSel . '&comensal=' . urlencode($comensalSel)
            : 'orders.php?vista=rapido';
        $productos   = buscarProductos(($catActual !== null && $catActual !== '') ? (int) $catActual : null, $qActual);
    ?>
    <div class="orders-layout">
        <section class="products-panel">

            <div class="orders-toprow">
                <form method="get" action="orders.php" class="search-bar" style="flex:1">
                    <input type="hidden" name="vista" value="<?= htmlspecialchars($vista) ?>">
                    <?php if ($esMesa): ?>
                        <input type="hidden" name="mesaId" value="<?= $mesaSel ?>">
                        <input type="hidden" name="comensal" value="<?= htmlspecialchars($comensalSel) ?>">
                    <?php endif; ?>
                    <span class="search-icon">🔍</span>
                    <input type="text" name="<?= $paramQ ?>" value="<?= htmlspecialchars($qActual ?? '') ?>" placeholder="Buscar producto...">
                </form>
                <?php if ($esMesa): ?>
                    <span class="section-badge">Mesa <?= $mesaSel ?> · Comensal <?= htmlspecialchars(str_replace('C', '', $comensalSel)) ?></span>
                    <a href="orders.php?vista=mesas" class="goto-mesas-btn" style="text-decoration:none">← Volver al salon</a>
                <?php else: ?>
                    <span class="section-badge">Seccion: <?= htmlspecialchars($_SESSION['seccionNombre'] ?? '') ?></span>
                <?php endif; ?>
            </div>

            <div class="bestsellers-row">
                <div class="row-label">Mas vendidos · <span style="font-weight:400;text-transform:none">tap para agregar</span></div>
                <div class="bestsellers-chips">
                <?php foreach (productosMasVendidos() as $rb): ?>
                    <form method="post" action="orders.php" style="display:inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="<?= $accionAdd ?>">
                        <?php renderHiddenCtx($vista, $mesaSel, $comensalSel); ?>
                        <input type="hidden" name="idProducto" value="<?= (int) $rb['id_producto'] ?>">
                        <button type="submit" class="bestseller-chip" style="border:1px solid var(--card-border)">
                            <span><?= htmlspecialchars($rb['nombre']) ?></span>
                            <span class="chip-price">$<?= number_format($rb['precio'], 2) ?></span>
                        </button>
                    </form>
                <?php endforeach; ?>
                </div>
            </div>

            <div class="cat-tabs">
                <a class="cat-tab <?= ($catActual === null) ? 'active' : '' ?>" href="<?= htmlspecialchars($urlBaseCat) ?>">Todas</a>
                <?php foreach (categoriasOrdenadas((int) $idSeccion) as $rc):
                    $activeCls = ((string) $rc['id_categoria'] === (string) $catActual) ? 'active' : '';
                ?>
                    <a class="cat-tab <?= $activeCls ?>" href="<?= htmlspecialchars($urlBaseCat . '&' . $paramCat . '=' . (int) $rc['id_categoria']) ?>"><?= htmlspecialchars($rc['nombre']) ?></a>
                <?php endforeach; ?>
            </div>

            <div class="product-grid">
                <?php if (empty($productos)): ?>
                    <div style="grid-column:1/-1;color:var(--text-muted);padding:24px;text-align:center">Sin resultados</div>
                <?php else: foreach ($productos as $rp): ?>
                    <form method="post" action="orders.php" style="display:contents">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="<?= $accionAdd ?>">
                        <?php renderHiddenCtx($vista, $mesaSel, $comensalSel); ?>
                        <input type="hidden" name="idProducto" value="<?= (int) $rp['id_producto'] ?>">
                        <button type="submit" class="product-card" style="border:none;text-align:left;cursor:pointer">
                            <div class="product-img"><span style="font-size:32px"><?= htmlspecialchars((string) ($rp['emoji'] ?? '')) ?></span></div>
                            <div class="product-body">
                                <div class="product-name"><?= htmlspecialchars($rp['nombre']) ?></div>
                                <div class="product-price">$<?= number_format($rp['precio'], 2) ?></div>
                                <div class="product-cat-badge"><?= htmlspecialchars($rp['subcat']) ?></div>
                            </div>
                        </button>
                    </form>
                <?php endforeach; endif; ?>
            </div>
        </section>

        <?php if (!$esMesa): ?>
        <aside class="ticket-panel">
            <div class="ticket-header">
                <div>
                    <div class="ticket-title">Comanda · Ticket</div>
                    <div class="ticket-num">Pedido rapido</div>
                </div>
                <form method="post" action="orders.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="accion" value="clearRapido">
                    <input type="hidden" name="vista" value="rapido">
                    <button type="submit" class="btn-ghost" style="font-size:11px">Limpiar</button>
                </form>
            </div>

            <div class="ticket-items">
                <?php $totalRapido = renderTicketItems($carritoRapido, 'qtyRapido', 'rapido'); ?>
            </div>

            <form method="post" action="orders.php">
                <?= csrf_field() ?>
                <div class="ticket-note">
                    <textarea name="nota" placeholder="Nota: termino medio, sin sal..." rows="2"></textarea>
                </div>
                <div class="ticket-total">
                    <span>Total</span>
                    <span class="total-amount">$<?= number_format($totalRapido, 2) ?></span>
                </div>
                <?php renderMetodoPagoRadios(); ?>
                <input type="hidden" name="vista" value="rapido">
                <div class="ticket-actions">
                    <button type="submit" name="accion" value="enviarRapido" class="btn-kitchen">Enviar a cocina</button>
                    <button type="submit" name="accion" value="cobrarRapido" class="btn-charge">Cobrar · Charge</button>
                </div>
            </form>
        </aside>

        <?php else:
            $comensales = $comensalesPorMesa[$mesaSel] ?? ['C1'];
            $carritoSel = $carritosMesa[$mesaSel . '_' . $comensalSel] ?? [];
        ?>
        <aside class="ticket-panel">
            <div class="ticket-header">
                <div>
                    <div class="ticket-title">Mesa <?= $mesaSel ?></div>
                    <div class="ticket-num">Cuenta por comensal</div>
                </div>
                <a href="orders.php?vista=mesas" class="btn-ghost" style="font-size:11px;text-decoration:none">✕</a>
            </div>

            <div style="padding:0 var(--sp-5)">
                <div class="comensal-tabs">
                    <?php foreach ($comensales as $c): ?>
                        <a href="orders.php?vista=mesas&mesaId=<?= $mesaSel ?>&comensal=<?= htmlspecialchars($c) ?>"
                           class="comensal-tab <?= ($c === $comensalSel) ? 'active' : '' ?>" style="text-decoration:none"><?= htmlspecialchars($c) ?></a>
                    <?php endforeach; ?>
                    <form method="post" action="orders.php" style="display:inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="addComensal">
                        <input type="hidden" name="vista" value="mesas">
                        <input type="hidden" name="idMesa" value="<?= $mesaSel ?>">
                        <button type="submit" class="comensal-tab add-btn">+</button>
                    </form>
                </div>
            </div>

            <div class="ticket-items">
                <?php $totalMesa = renderTicketItems($carritoSel, 'qtyMesa', 'mesas', $mesaSel, $comensalSel); ?>
            </div>

            <form method="post" action="orders.php">
                <?= csrf_field() ?>
                <div class="ticket-total">
                    <span>Subtotal <?= htmlspecialchars($comensalSel) ?></span>
                    <span class="total-amount">$<?= number_format($totalMesa, 2) ?></span>
                </div>
                <?php renderMetodoPagoRadios(); ?>
                <?php renderHiddenCtx('mesas', $mesaSel, $comensalSel); ?>
                <div class="ticket-actions">
                    <button type="submit" name="accion" value="enviarMesa" class="btn-kitchen">Enviar a cocina</button>
                    <button type="submit" name="accion" value="cobrarMesa" class="btn-charge">Cobrar comensal</button>
                </div>
            </form>
        </aside>
        <?php endif; ?>
    </div>
    <?php endif; ?>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>

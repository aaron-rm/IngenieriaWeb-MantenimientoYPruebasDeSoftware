<?php
/**
 * ============================================================
 * orders.php — Toma de pedidos: Pedido rapido + Mesas.
 *
 * Toda la logica de negocio esta en PHP embebido con patron
 * Post/Redirect/Get (sin frameworks, sin AJAX). Los carritos temporales
 * viven en $_SESSION y los pedidos/facturas se persisten en MySQL via PDO.
 *
 * Roles: $rolesPermitidos = ['cashier', 'supervisor', 'gerente'].
 * Acciones POST/GET:
 *   - POST accion=addRapido / qtyRapido / clearRapido: gestiona $_SESSION['carritoRapido'].
 *   - POST accion=enviarRapido / cobrarRapido: crea pedido rapido en BD y, si cobra, factura.
 *   - POST accion=cobrarListo: cobra un pedido marcado 'listo' por cocina.
 *   - POST accion=addComensal / addMesaProducto / qtyMesa: gestiona comensales y carritos por mesa.
 *   - POST accion=enviarMesa / cobrarMesa: crea pedido de mesa en BD, factura si cobra y libera mesa si queda vacia.
 *   - GET vista ('rapido' | 'mesas'), cat, q, mesaId, comensal, catMesa, qMesa: filtros y navegacion de vista.
 *     (Nota: aunque linea 40 lee $_GET['accion'], solo se procesa cuando REQUEST_METHOD === 'POST'.)
 * Dependencias de datos.php: validarMetodoPago(), calcularTotal(), crearPedido(),
 *   crearFactura(), cambiarEstadoMesa(), pedidosListosSinCobrar(), productosMasVendidos(),
 *   categoriasOrdenadas(), buscarProductos(), productoPorId(), listarMesas().
 * ============================================================
 */
$rolesPermitidos = ['cashier', 'supervisor', 'gerente'];
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/datos.php';

// ---------------------------------------------------------
// Datos de la sesion
// ---------------------------------------------------------
$idUsuario      = $_SESSION['idUsuario'] ?? null;
$idSeccion      = $_SESSION['idSeccion'] ?? 1; // gerente/supervisor sin seccion -> Restaurante por defecto
$nombreUsuario  = $_SESSION['nombre'] ?? null;
$toast          = null; // mensaje que se muestra despues de una accion

// ---------------------------------------------------------
// Carrito de "Pedido rapido" guardado en SESION
// [idProducto => cantidad]
// ---------------------------------------------------------
$carritoRapido = $_SESSION['carritoRapido'] ?? [];

// ---------------------------------------------------------
// Carritos por Mesa+Comensal guardados en SESION
// ["idMesa_comensal" => [idProducto => cantidad]]
// ---------------------------------------------------------
$carritosMesa = $_SESSION['carritosMesa'] ?? [];

// Lista de comensales activos por mesa: [idMesa => [C1, C2, ...]]
$comensalesPorMesa = $_SESSION['comensalesPorMesa'] ?? [];

// ---------------------------------------------------------
// Procesar ACCIONES enviadas por formularios (POST) - patron
// Post/Redirect/Get para evitar reenvios al refrescar la pagina
// ---------------------------------------------------------
$accion = $_POST['accion'] ?? ($_GET['accion'] ?? null);

if ($accion !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {

    // Contexto (mesa/comensal) para reconstruir la redireccion sin perder
    // la pantalla en la que estaba el usuario (patron Post/Redirect/Get)
    $mesaIdCtx   = $_POST['idMesa'] ?? null;
    $comensalCtx = $_POST['comensal'] ?? null;

    try {
        // Agrega una unidad del producto al carrito rapido en sesion
        if ($accion === 'addRapido') {
            $idProd = (int) $_POST['idProducto'];
            $carritoRapido[$idProd] = ($carritoRapido[$idProd] ?? 0) + 1;

        // Incrementa o decrementa la cantidad de un producto del carrito rapido
        } elseif ($accion === 'qtyRapido') {
            $idProd = (int) $_POST['idProducto'];
            $delta  = (int) $_POST['delta'];
            if (isset($carritoRapido[$idProd])) {
                $nueva = $carritoRapido[$idProd] + $delta;
                if ($nueva <= 0) unset($carritoRapido[$idProd]);
                else $carritoRapido[$idProd] = $nueva;
            }

        // Vacia por completo el carrito de pedido rapido
        } elseif ($accion === 'clearRapido') {
            $carritoRapido = [];

        // Envia el pedido rapido a cocina o lo crea y cobra de inmediato generando factura
        } elseif ($accion === 'enviarRapido' || $accion === 'cobrarRapido') {
            if (!empty($carritoRapido)) {
                $nota          = $_POST['nota'] ?? null;
                $esCobro       = ($accion === 'cobrarRapido');
                $metodoPago    = $_POST['metodoPago'] ?? null;

                // Validamos el metodo de pago ANTES de crear nada (si falla, no queda un pedido a medias)
                if ($esCobro) validarMetodoPago($metodoPago);

                // Calculamos el total con los precios del catalogo (nunca confiar en el cliente)
                $total = calcularTotal($carritoRapido);

                $idPedidoNuevo = crearPedido([
                    'origen'      => 'rapido',
                    'id_usuario'  => $idUsuario,
                    'id_seccion'  => $idSeccion,
                    'estado'      => 'pendiente',
                    'nota'        => ($nota !== null && trim($nota) !== '') ? trim($nota) : null,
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

        // Cobra un pedido que la cocina ya marco como "listo" (cierra el ciclo cocina -> caja)
        } elseif ($accion === 'cobrarListo') {
            $idPedidoListo   = (int) ($_POST['idPedido'] ?? 0);
            $metodoPagoListo = $_POST['metodoPago'] ?? null;
            validarMetodoPago($metodoPagoListo);
            crearFactura($idPedidoListo, 0.0, $metodoPagoListo, (int) $idSeccion, true);

            $toast = "Pedido #$idPedidoListo cobrado. Factura generada.";

        // Crea una nueva cuenta de comensal (C2, C3, ...) dentro de la mesa seleccionada
        } elseif ($accion === 'addComensal') {
            $idMesa = (int) $_POST['idMesa'];
            $lista = $comensalesPorMesa[$idMesa] ?? null;
            if ($lista === null) { $lista = ['C1']; }
            $nuevoComensal = 'C' . (count($lista) + 1);
            $lista[] = $nuevoComensal;
            $comensalesPorMesa[$idMesa] = $lista;
            $comensalCtx = $nuevoComensal; // al agregar comensal saltamos directo a su cuenta

        // Agrega un producto al carrito del comensal y marca la mesa como ocupada
        } elseif ($accion === 'addMesaProducto') {
            $idMesa   = (int) $_POST['idMesa'];
            $comensal = $_POST['comensal'];
            $idProd   = (int) $_POST['idProducto'];
            $clave    = $idMesa . '_' . $comensal;
            $carritoC = $carritosMesa[$clave] ?? [];
            $carritoC[$idProd] = ($carritoC[$idProd] ?? 0) + 1;
            $carritosMesa[$clave] = $carritoC;
            // marcar mesa como ocupada
            cambiarEstadoMesa($idMesa, 'ocupada');

        // Ajusta la cantidad de un producto en el carrito de un comensal
        } elseif ($accion === 'qtyMesa') {
            $idMesa   = (int) $_POST['idMesa'];
            $comensal = $_POST['comensal'];
            $idProd   = (int) $_POST['idProducto'];
            $delta    = (int) $_POST['delta'];
            $clave    = $idMesa . '_' . $comensal;
            if (isset($carritosMesa[$clave][$idProd])) {
                $nueva = $carritosMesa[$clave][$idProd] + $delta;
                if ($nueva <= 0) unset($carritosMesa[$clave][$idProd]);
                else $carritosMesa[$clave][$idProd] = $nueva;
            }

        // Envia el pedido del comensal a cocina o lo cobra generando factura y liberando mesa si queda vacia
        } elseif ($accion === 'enviarMesa' || $accion === 'cobrarMesa') {
            $idMesa   = (int) $_POST['idMesa'];
            $comensal = $_POST['comensal'];
            $clave    = $idMesa . '_' . $comensal;
            $carritoC = $carritosMesa[$clave] ?? [];

            if (!empty($carritoC)) {
                $esCobro       = ($accion === 'cobrarMesa');
                $metodoPago    = $_POST['metodoPago'] ?? null;

                // Validamos el metodo de pago ANTES de crear nada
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

                    // liberamos al comensal de la sesion
                    unset($carritosMesa[$clave]);
                    $lista = $comensalesPorMesa[$idMesa] ?? null;
                    if ($lista !== null) {
                        $lista = array_values(array_diff($lista, [$comensal]));
                        $comensalesPorMesa[$idMesa] = $lista;
                    }

                    // si ya no quedan comensales activos para esa mesa, la liberamos
                    $mesaVacia = ($lista === null || empty($lista));
                    if ($mesaVacia) {
                        cambiarEstadoMesa($idMesa, 'libre');
                        // Mesa liberada (vuelve a su color original) -> al redirigir
                        // regresamos al salon de mesas en vez de quedarnos en esta mesa
                        $mesaIdCtx = null;
                        $comensalCtx = null;
                    } else {
                        // Siguen quedando comensales en la mesa: saltamos al primero activo
                        $comensalCtx = $lista[0];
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

    $_SESSION['carritoRapido']      = $carritoRapido;
    $_SESSION['carritosMesa']       = $carritosMesa;
    $_SESSION['comensalesPorMesa']  = $comensalesPorMesa;
    $_SESSION['toastOrders']        = $toast;

    // Redirigimos preservando mesa/comensal (si aplica) para no perder la
    // pantalla en la que estaba el usuario (patron Post/Redirect/Get).
    $redirectUrl = 'orders.php';
    $vistaParam = $_POST['vista'] ?? null;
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

// Recuperamos el toast dejado por una redireccion anterior
if ($toast === null) {
    $toast = $_SESSION['toastOrders'] ?? null;
    unset($_SESSION['toastOrders']);
}

$vista     = (isset($_GET['vista']) && is_string($_GET['vista'])) ? $_GET['vista'] : 'rapido';
$catFiltro = (isset($_GET['cat']) && is_string($_GET['cat'])) ? $_GET['cat'] : null;
$q         = (isset($_GET['q']) && is_string($_GET['q'])) ? $_GET['q'] : null;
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

    <!-- Tabs Pedido rapido / Mesas (navegacion simple por enlace, sin JS) -->
    <div class="view-tabs">
        <a class="view-tab <?= ($vista === 'rapido') ? 'active' : '' ?>" href="orders.php?vista=rapido">⚡ Pedido rapido</a>
        <a class="view-tab <?= ($vista === 'mesas') ? 'active' : '' ?>" href="orders.php?vista=mesas">⬛ Mesas · Tables</a>
    </div>

    <?php if ($vista === 'rapido'): ?>
    <?php /* ============================================================
             VISTA: PEDIDO RAPIDO
             ============================================================ */ ?>

    <?php /* Pedidos que la cocina ya marco "Listo" y esperan cobro (cierra el ciclo cocina -> caja) */
        $listos = pedidosListosSinCobrar((int) $idSeccion);
    ?>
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

    <div class="orders-layout">
        <section class="products-panel">

            <div class="orders-toprow">
                <form method="get" action="orders.php" class="search-bar" style="flex:1">
                    <input type="hidden" name="vista" value="rapido">
                    <span class="search-icon">🔍</span>
                    <input type="text" name="q" value="<?= htmlspecialchars($q ?? '') ?>" placeholder="Buscar producto...">
                </form>
                <span class="section-badge">Seccion: <?= htmlspecialchars($_SESSION['seccionNombre'] ?? '') ?></span>
            </div>

            <?php /* ---- Mas vendidos ---- */ ?>
            <div class="bestsellers-row">
                <div class="row-label">Mas vendidos · <span style="font-weight:400;text-transform:none">tap para agregar</span></div>
                <div class="bestsellers-chips">
                <?php
                    foreach (productosMasVendidos() as $rb):
                ?>
                    <form method="post" action="orders.php" style="display:inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="addRapido">
                        <input type="hidden" name="vista" value="rapido">
                        <input type="hidden" name="idProducto" value="<?= (int) $rb['id_producto'] ?>">
                        <button type="submit" class="bestseller-chip" style="border:1px solid var(--card-border)">
                            <span><?= htmlspecialchars($rb['nombre']) ?></span>
                            <span class="chip-price">$<?= number_format($rb['precio'], 2) ?></span>
                        </button>
                    </form>
                <?php endforeach; ?>
                </div>
            </div>

            <?php /* ---- Categorias (propia seccion primero) ---- */ ?>
            <div class="cat-tabs">
                <a class="cat-tab <?= ($catFiltro === null) ? 'active' : '' ?>" href="orders.php?vista=rapido">Todas</a>
                <?php
                    foreach (categoriasOrdenadas((int) $idSeccion) as $rc):
                        $activeCls = ((string) $rc['id_categoria'] === (string) $catFiltro) ? 'active' : '';
                ?>
                    <a class="cat-tab <?= $activeCls ?>" href="orders.php?vista=rapido&cat=<?= (int) $rc['id_categoria'] ?>"><?= htmlspecialchars($rc['nombre']) ?></a>
                <?php endforeach; ?>
            </div>

            <?php /* ---- Grid de productos segun filtro/busqueda ---- */ ?>
            <div class="product-grid">
                <?php
                    $productos = buscarProductos(
                        ($catFiltro !== null && $catFiltro !== '') ? (int) $catFiltro : null,
                        $q
                    );

                    if (empty($productos)):
                ?>
                        <div style="grid-column:1/-1;color:var(--text-muted);padding:24px;text-align:center">Sin resultados</div>
                <?php else: foreach ($productos as $rp2): ?>
                    <form method="post" action="orders.php" style="display:contents">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="addRapido">
                        <input type="hidden" name="vista" value="rapido">
                        <input type="hidden" name="idProducto" value="<?= (int) $rp2['id_producto'] ?>">
                        <button type="submit" class="product-card" style="border:none;text-align:left;cursor:pointer">
                            <div class="product-img"><span style="font-size:32px"><?= htmlspecialchars((string) ($rp2['emoji'] ?? '')) ?></span></div>
                            <div class="product-body">
                                <div class="product-name"><?= htmlspecialchars($rp2['nombre']) ?></div>
                                <div class="product-price">$<?= number_format($rp2['precio'], 2) ?></div>
                                <div class="product-cat-badge"><?= htmlspecialchars($rp2['subcat']) ?></div>
                            </div>
                        </button>
                    </form>
                <?php endforeach; endif; ?>
            </div>
        </section>

        <?php /* ============== TICKET / CARRITO ============== */ ?>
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
            <?php
                $totalRapido = 0;
                if (empty($carritoRapido)):
            ?>
                <div class="ticket-empty"><span>Sin productos</span><span class="text-muted text-xs">Toca un producto para agregar</span></div>
            <?php
                else:
                    foreach ($carritoRapido as $idProd => $cant):
                        $rt = productoPorId((int) $idProd);
                        if ($rt):
                            $subtotal = $rt['precio'] * $cant;
                            $totalRapido += $subtotal;
            ?>
                <div class="ticket-item">
                    <div class="qty-control">
                        <form method="post" action="orders.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="accion" value="qtyRapido">
                            <input type="hidden" name="vista" value="rapido">
                            <input type="hidden" name="idProducto" value="<?= (int) $idProd ?>">
                            <input type="hidden" name="delta" value="-1">
                            <button type="submit" class="qty-btn">−</button>
                        </form>
                        <span class="qty-val"><?= (int) $cant ?></span>
                        <form method="post" action="orders.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="accion" value="qtyRapido">
                            <input type="hidden" name="vista" value="rapido">
                            <input type="hidden" name="idProducto" value="<?= (int) $idProd ?>">
                            <input type="hidden" name="delta" value="1">
                            <button type="submit" class="qty-btn">+</button>
                        </form>
                    </div>
                    <div class="ticket-item-info">
                        <div class="ticket-item-name"><?= htmlspecialchars($rt['nombre']) ?></div>
                        <div class="ticket-item-price">$<?= number_format($subtotal, 2) ?></div>
                    </div>
                </div>
            <?php
                        endif;
                    endforeach;
                endif;
            ?>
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

            <div class="payment-row">
                <span class="pay-label">Metodo de pago (solo para Cobrar)</span>
                <div class="pay-options">
                    <label class="pay-opt"><input type="radio" name="metodoPago" value="efectivo" checked><span>Efectivo</span></label>
                    <label class="pay-opt"><input type="radio" name="metodoPago" value="yappy"><span>Yappy</span></label>
                    <label class="pay-opt"><input type="radio" name="metodoPago" value="tarjeta"><span>Tarjeta</span></label>
                </div>
            </div>

            <input type="hidden" name="vista" value="rapido">
            <div class="ticket-actions">
                <button type="submit" name="accion" value="enviarRapido" class="btn-kitchen">Enviar a cocina</button>
                <button type="submit" name="accion" value="cobrarRapido" class="btn-charge">Cobrar · Charge</button>
            </div>
            </form>
        </aside>
    </div>

    <?php else: ?>
    <?php /* ============================================================
             VISTA: MESAS
             ============================================================ */
        $mesaSel     = isset($_GET['mesaId']) ? (int) $_GET['mesaId'] : -1;
        $comensalSel = (isset($_GET['comensal']) && is_string($_GET['comensal']) && $_GET['comensal'] !== '') ? $_GET['comensal'] : 'C1';
        $catMesa     = (isset($_GET['catMesa']) && is_string($_GET['catMesa'])) ? $_GET['catMesa'] : null;
        $qMesa       = (isset($_GET['qMesa']) && is_string($_GET['qMesa'])) ? $_GET['qMesa'] : null;
    ?>

    <?php if ($mesaSel === -1): ?>
    <?php /* ---------- SALON: elegir una mesa ---------- */ ?>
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
                <?php
                    foreach (listarMesas() as $rm):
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
        // Mesa seleccionada: pantalla de toma de pedido igual a "Pedido rapido"
        // (busqueda + mas vendidos + categorias + grid), pero acotada a esta
        // Mesa + Comensal. Los tabs de comensal permiten manejar varios
        // clientes en la misma mesa, cada uno con su propio carrito/cuenta.
        $comensales = $comensalesPorMesa[$mesaSel] ?? ['C1'];
    ?>
    <div class="orders-layout">
        <section class="products-panel">

            <div class="orders-toprow">
                <form method="get" action="orders.php" class="search-bar" style="flex:1">
                    <input type="hidden" name="vista" value="mesas">
                    <input type="hidden" name="mesaId" value="<?= $mesaSel ?>">
                    <input type="hidden" name="comensal" value="<?= htmlspecialchars($comensalSel) ?>">
                    <span class="search-icon">🔍</span>
                    <input type="text" name="qMesa" value="<?= htmlspecialchars($qMesa ?? '') ?>" placeholder="Buscar producto...">
                </form>
                <span class="section-badge">Mesa <?= $mesaSel ?> · Comensal <?= htmlspecialchars(str_replace('C', '', $comensalSel)) ?></span>
                <a href="orders.php?vista=mesas" class="goto-mesas-btn" style="text-decoration:none">← Volver al salon</a>
            </div>

            <?php /* ---- Mas vendidos ---- */ ?>
            <div class="bestsellers-row">
                <div class="row-label">Mas vendidos · <span style="font-weight:400;text-transform:none">tap para agregar</span></div>
                <div class="bestsellers-chips">
                <?php
                    foreach (productosMasVendidos() as $rbm):
                ?>
                    <form method="post" action="orders.php" style="display:inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="addMesaProducto">
                        <input type="hidden" name="vista" value="mesas">
                        <input type="hidden" name="idMesa" value="<?= $mesaSel ?>">
                        <input type="hidden" name="comensal" value="<?= htmlspecialchars($comensalSel) ?>">
                        <input type="hidden" name="idProducto" value="<?= (int) $rbm['id_producto'] ?>">
                        <button type="submit" class="bestseller-chip" style="border:1px solid var(--card-border)">
                            <span><?= htmlspecialchars($rbm['nombre']) ?></span>
                            <span class="chip-price">$<?= number_format($rbm['precio'], 2) ?></span>
                        </button>
                    </form>
                <?php endforeach; ?>
                </div>
            </div>

            <?php /* ---- Categorias (propia seccion primero) ---- */ ?>
            <div class="cat-tabs">
                <a class="cat-tab <?= ($catMesa === null) ? 'active' : '' ?>" href="orders.php?vista=mesas&mesaId=<?= $mesaSel ?>&comensal=<?= htmlspecialchars($comensalSel) ?>">Todas</a>
                <?php
                    foreach (categoriasOrdenadas((int) $idSeccion) as $rcm):
                        $activeClsM = ((string) $rcm['id_categoria'] === (string) $catMesa) ? 'active' : '';
                ?>
                    <a class="cat-tab <?= $activeClsM ?>" href="orders.php?vista=mesas&mesaId=<?= $mesaSel ?>&comensal=<?= htmlspecialchars($comensalSel) ?>&catMesa=<?= (int) $rcm['id_categoria'] ?>"><?= htmlspecialchars($rcm['nombre']) ?></a>
                <?php endforeach; ?>
            </div>

            <?php /* ---- Grid de productos segun filtro/busqueda ---- */ ?>
            <div class="product-grid">
                <?php
                    $productosM = buscarProductos(
                        ($catMesa !== null && $catMesa !== '') ? (int) $catMesa : null,
                        $qMesa
                    );

                    if (empty($productosM)):
                ?>
                        <div style="grid-column:1/-1;color:var(--text-muted);padding:24px;text-align:center">Sin resultados</div>
                <?php else: foreach ($productosM as $rpm): ?>
                    <form method="post" action="orders.php" style="display:contents">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="addMesaProducto">
                        <input type="hidden" name="vista" value="mesas">
                        <input type="hidden" name="idMesa" value="<?= $mesaSel ?>">
                        <input type="hidden" name="comensal" value="<?= htmlspecialchars($comensalSel) ?>">
                        <input type="hidden" name="idProducto" value="<?= (int) $rpm['id_producto'] ?>">
                        <button type="submit" class="product-card" style="border:none;text-align:left;cursor:pointer">
                            <div class="product-img"><span style="font-size:32px"><?= htmlspecialchars((string) ($rpm['emoji'] ?? '')) ?></span></div>
                            <div class="product-body">
                                <div class="product-name"><?= htmlspecialchars($rpm['nombre']) ?></div>
                                <div class="product-price">$<?= number_format($rpm['precio'], 2) ?></div>
                                <div class="product-cat-badge"><?= htmlspecialchars($rpm['subcat']) ?></div>
                            </div>
                        </button>
                    </form>
                <?php endforeach; endif; ?>
            </div>
        </section>

        <?php /* ============== TICKET DE LA MESA / COMENSAL ============== */ ?>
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
            <?php
                $claveSel   = $mesaSel . '_' . $comensalSel;
                $carritoSel = $carritosMesa[$claveSel] ?? [];
                $totalMesa  = 0;
                if (empty($carritoSel)):
            ?>
                <div class="ticket-empty"><span>Sin productos</span><span class="text-muted text-xs">Toca un producto para agregar</span></div>
            <?php
                else:
                    foreach ($carritoSel as $idProd => $cant):
                        $rtm = productoPorId((int) $idProd);
                        if ($rtm):
                            $subM = $rtm['precio'] * $cant;
                            $totalMesa += $subM;
            ?>
                <div class="ticket-item">
                    <div class="qty-control">
                        <form method="post" action="orders.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="accion" value="qtyMesa">
                            <input type="hidden" name="vista" value="mesas">
                            <input type="hidden" name="idMesa" value="<?= $mesaSel ?>">
                            <input type="hidden" name="comensal" value="<?= htmlspecialchars($comensalSel) ?>">
                            <input type="hidden" name="idProducto" value="<?= (int) $idProd ?>">
                            <input type="hidden" name="delta" value="-1">
                            <button type="submit" class="qty-btn">−</button>
                        </form>
                        <span class="qty-val"><?= (int) $cant ?></span>
                        <form method="post" action="orders.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="accion" value="qtyMesa">
                            <input type="hidden" name="vista" value="mesas">
                            <input type="hidden" name="idMesa" value="<?= $mesaSel ?>">
                            <input type="hidden" name="comensal" value="<?= htmlspecialchars($comensalSel) ?>">
                            <input type="hidden" name="idProducto" value="<?= (int) $idProd ?>">
                            <input type="hidden" name="delta" value="1">
                            <button type="submit" class="qty-btn">+</button>
                        </form>
                    </div>
                    <div class="ticket-item-info">
                        <div class="ticket-item-name"><?= htmlspecialchars($rtm['nombre']) ?></div>
                        <div class="ticket-item-price">$<?= number_format($subM, 2) ?></div>
                    </div>
                </div>
            <?php
                        endif;
                    endforeach;
                endif;
            ?>
            </div>

            <form method="post" action="orders.php">
            <?= csrf_field() ?>
            <div class="ticket-total">
                <span>Subtotal <?= htmlspecialchars($comensalSel) ?></span>
                <span class="total-amount">$<?= number_format($totalMesa, 2) ?></span>
            </div>

            <div class="payment-row">
                <span class="pay-label">Metodo de pago (solo para Cobrar)</span>
                <div class="pay-options">
                    <label class="pay-opt"><input type="radio" name="metodoPago" value="efectivo" checked><span>Efectivo</span></label>
                    <label class="pay-opt"><input type="radio" name="metodoPago" value="yappy"><span>Yappy</span></label>
                    <label class="pay-opt"><input type="radio" name="metodoPago" value="tarjeta"><span>Tarjeta</span></label>
                </div>
            </div>

            <input type="hidden" name="vista" value="mesas">
            <input type="hidden" name="idMesa" value="<?= $mesaSel ?>">
            <input type="hidden" name="comensal" value="<?= htmlspecialchars($comensalSel) ?>">
            <div class="ticket-actions">
                <button type="submit" name="accion" value="enviarMesa" class="btn-kitchen">Enviar a cocina</button>
                <button type="submit" name="accion" value="cobrarMesa" class="btn-charge">Cobrar comensal</button>
            </div>
            </form>
        </aside>
    </div>
    <?php endif; ?>

    <?php endif; ?>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>

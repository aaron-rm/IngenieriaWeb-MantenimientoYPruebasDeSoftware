<?php
/**
 * comandas.php — Pantalla de cocina (KDS) con auto-refresco cada 6 segundos.
 * Roles: comandas, cashier, supervisor, gerente.
 * Acciones POST: togglePreparado (marca/desmarca un plato), setEstado (pasa pedido a 'en_preparacion' o 'listo').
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
$pedidos = pedidosPorEstado(['pendiente', 'en_preparacion']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comandas · MiPedido</title>
    <!-- Refresco automático cada 6s para actualizar la cola sin usar JavaScript ni WebSockets -->
    <meta http-equiv="refresh" content="6">
    <link rel="stylesheet" href="<?= CSS_URL ?>main.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>layout.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>comandas.css">
    <style> body[data-page="comandas"] { background:#2a2a2a; } </style>
</head>
<body data-page="comandas">

<?php require __DIR__ . '/../includes/header.php'; ?>

<main class="main-content" style="min-height:auto;background:#2a2a2a">

    <?php if ($toast !== null): ?>
        <div class="alert-box alert-error"><?= htmlspecialchars($toast) ?></div>
    <?php endif; ?>

    <div class="comandas-header">
        <div>
            <div class="page-title" style="color:#fff">Comandas</div>
            <div class="page-subtitle" style="color:rgba(255,255,255,.5)">Cocina · Kitchen display (se actualiza cada 6s)</div>
        </div>
    </div>

    <div class="rules-bar">
        <span>📌 Tachar plato = ya preparado</span>
        <span>·</span>
        <span>"Listo" saca la comanda de la fila</span>
        <span>·</span>
        <span>Orden de entrada ↑ arriba</span>
    </div>

    <div class="comanda-grid">
    <?php if (empty($pedidos)): ?>
        <div class="empty-queue">
            <span class="empty-icon">✅</span>
            <span>Fila vacia · Queue clear</span>
        </div>
    <?php else: foreach ($pedidos as $rped):
        $idPedido  = (int) $rped['id_pedido'];
        $origenTxt = ($rped['origen'] === 'mesa') ? ('Mesa ' . $rped['id_mesa'] . ' · ' . $rped['comensal']) : 'Rapido';
        $detalles  = detallesDePedido($idPedido);

        // Si todos los platos individuales están tachados, destacamos el botón para sacar la comanda de la fila
        $todoListo = !empty($detalles);
        foreach ($detalles as $d) {
            if (!$d['preparado']) { $todoListo = false; break; }
        }
    ?>
        <div class="comanda-card <?= $todoListo ? 'all-done' : '' ?>">
            <div class="card-accent"></div>
            <div class="comanda-card-header">
                <div>
                    <div class="comanda-num">#<?= $idPedido ?></div>
                    <div class="comanda-origin"><?= htmlspecialchars($origenTxt) ?></div>
                </div>
                <div class="comanda-time"><?= date('H:i', strtotime($rped['fecha_hora'])) ?></div>
            </div>
            <div class="comanda-items">
                <?php foreach ($detalles as $rdet):
                    $preparado = (bool) $rdet['preparado'];
                ?>
                    <form method="post" action="comandas.php" style="display:flex;align-items:center;gap:8px;padding:6px 8px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="togglePreparado">
                        <input type="hidden" name="idDetalle" value="<?= (int) $rdet['id_detalle'] ?>">
                        <button type="submit" class="item-check" style="cursor:pointer"><?= $preparado ? '✓' : '' ?></button>
                        <span style="font-size:13px;<?= $preparado ? 'text-decoration:line-through;color:#999' : 'color:#1a1a1a' ?>">
                            <?= (int) $rdet['cantidad'] ?>× <?= htmlspecialchars($rdet['nombre']) ?>
                        </span>
                    </form>
                <?php endforeach; ?>
                <?php if ($rped['nota'] !== null): ?>
                    <div class="item-note" style="padding:0 8px">📝 <?= htmlspecialchars($rped['nota']) ?></div>
                <?php endif; ?>
            </div>
            <div class="comanda-footer">
                <?php if ($todoListo): ?>
                    <form method="post" action="comandas.php" style="width:100%">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="setEstado">
                        <input type="hidden" name="idPedido" value="<?= $idPedido ?>">
                        <input type="hidden" name="estado" value="listo">
                        <button type="submit" class="btn-listo-full">✓ Listo — sale de la fila</button>
                    </form>
                <?php else: ?>
                    <form method="post" action="comandas.php" style="flex:1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="setEstado">
                        <input type="hidden" name="idPedido" value="<?= $idPedido ?>">
                        <input type="hidden" name="estado" value="en_preparacion">
                        <button type="submit" class="estado-btn proceso <?= ($rped['estado'] === 'en_preparacion') ? '' : 'inactive' ?>">En proceso</button>
                    </form>
                    <form method="post" action="comandas.php" style="flex:1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="setEstado">
                        <input type="hidden" name="idPedido" value="<?= $idPedido ?>">
                        <input type="hidden" name="estado" value="listo">
                        <button type="submit" class="estado-btn listo">Listo</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; endif; ?>
    </div>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>

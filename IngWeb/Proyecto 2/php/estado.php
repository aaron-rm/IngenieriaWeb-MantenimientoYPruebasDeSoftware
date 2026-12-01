<?php
/**
 * estado.php — Pagina publica de diagnostico del sistema y base de datos.
 *
 * Muestra la version de PHP, datos no sensibles de conexion (host, puerto,
 * base de datos, usuario) y tablas clave encontradas, sin exponer nunca la
 * contrasena ni trazas internas.
 *
 * Roles: Publica (no requiere sesion).
 * Acciones POST/GET: Ninguna. Los datos de conexion solo se muestran al gerente.
 * Dependencias: includes/config.php, includes/reportes.php.
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/reportes.php';

$estado = estadoBaseDatos();

// Escapa y muestra un texto de reserva si viene vacio
$h = fn($valor, string $vacio = '(vacío)'): string =>
    htmlspecialchars((string) $valor !== '' ? (string) $valor : $vacio, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estado del sistema · MiPedido</title>
    <link rel="stylesheet" href="<?= CSS_URL ?>main.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>layout.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>login.css">
</head>
<body class="public-page-body">

    <?php require __DIR__ . '/includes/header.php'; ?>

    <main class="public-main">
        <section class="login-card" style="max-width:640px;margin:0 auto;">
            <div class="card-logo">
                <div class="card-logo-text"><em>MiPedido<span class="dot">.</span></em></div>
                <div class="card-logo-sub">Estado del sistema</div>
            </div>

            <div class="alert-box <?= $estado['ok'] ? 'alert-success' : 'alert-error' ?>">
                <?= $estado['ok']
                    ? '✅ La base de datos responde correctamente.'
                    : '⚠ No se pudo conectar a la base de datos.' ?>
            </div>

            <?php if ($estado['error'] !== null): ?>
                <p class="text-xs text-muted" style="margin:0 0 14px">
                    <?= $h($estado['error']) ?>
                </p>
            <?php endif; ?>

            <?php // Los datos de conexion solo los ve el gerente; el publico solo ve OK/fallo
            if (($_SESSION['rol'] ?? '') === 'gerente'): ?>
            <table class="data-table" style="width:100%;font-size:13px">
                <tbody>
                    <tr>
                        <th style="text-align:left">Estado</th>
                        <td><?= $h($estado['estado']) ?></td>
                    </tr>
                    <tr>
                        <th style="text-align:left">PHP</th>
                        <td><?= $h(PHP_VERSION) ?></td>
                    </tr>
                    <tr>
                        <th style="text-align:left">Host MySQL</th>
                        <td><?= $h($estado['host']) ?></td>
                    </tr>
                    <tr>
                        <th style="text-align:left">Puerto</th>
                        <td><?= $h($estado['puerto']) ?></td>
                    </tr>
                    <tr>
                        <th style="text-align:left">Base de datos</th>
                        <td><?= $h($estado['base'], '(vacía)') ?></td>
                    </tr>
                    <tr>
                        <th style="text-align:left">Usuario</th>
                        <td><?= $h($estado['usuario']) ?></td>
                    </tr>
                    <tr>
                        <th style="text-align:left">Tablas encontradas</th>
                        <td><?= $h(implode(', ', $estado['tablas_encontradas'] ?? []), 'Ninguna') ?></td>
                    </tr>
                </tbody>
            </table>
            <?php endif; ?>

            <p class="text-xs text-muted" style="margin-top:14px">
                Si faltan datos, revisa <code>config/database.local.php</code> o las variables de entorno
                <code>DB_HOST</code>, <code>DB_PORT</code>, <code>DB_NAME</code>, <code>DB_USER</code> y
                <code>DB_PASS</code> del despliegue.
            </p>

            <p style="text-align:center;margin-top:18px">
                <a href="<?= APP_URL ?>home.php" class="btn-secondary">Volver al inicio</a>
            </p>
        </section>
    </main>

    <?php require __DIR__ . '/includes/footer.php'; ?>
</body>
</html>

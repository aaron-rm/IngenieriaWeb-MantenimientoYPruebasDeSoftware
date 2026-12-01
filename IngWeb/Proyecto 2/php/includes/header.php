<?php
/**
 * header.php — Banner superior y barra de navegación principal adaptable por rol.
 * Roles: público o autenticado (muestra enlaces según $_SESSION['rol']).
 * Acciones: ninguna.
 */
require_once __DIR__ . '/config.php';

$rolActual   = $_SESSION['rol'] ?? null;
$nombreUser  = $_SESSION['nombre'] ?? null;
$seccionUser = $_SESSION['seccionNombre'] ?? '';
$logueado    = ($rolActual !== null);
?>
<header class="site-banner">
    <a href="<?= APP_URL ?>home.php" class="brand-logo-link">
        <img src="<?= IMG_URL ?>logo-malu.png" alt="Logo Restaurante MaLu" class="brand-logo-img">
        <span class="brand-logo-text">Mi<span class="dot-pink">Pedido</span></span>
    </a>

    <div class="banner-right">
        <a href="https://www.google.com" target="_blank" rel="noopener" class="banner-icon" title="Buscar en Google"><p>Google</p></a>
        <a href="https://www.facebook.com" target="_blank" rel="noopener" class="banner-icon" title="Facebook">Facebook</a>
        <a href="https://www.instagram.com" target="_blank" rel="noopener" class="banner-icon" title="Instagram">Instagram</a>

        <?php if ($logueado): ?>
            <span class="banner-user">
                <strong><?= htmlspecialchars($nombreUser) ?></strong> · <?= htmlspecialchars(strtoupper($rolActual)) ?>
                <?php if ($seccionUser !== ''): ?> · <?= htmlspecialchars($seccionUser) ?><?php endif; ?>
            </span>
            <a href="<?= APP_URL ?>logout.php" class="btn-logout-top">Salir</a>
        <?php else: ?>
            <a href="<?= APP_URL ?>login.php" class="btn-logout-top">Iniciar sesion</a>
        <?php endif; ?>
    </div>
</header>

<nav class="main-nav">
    <a href="<?= APP_URL ?>home.php" class="main-nav-item">Home</a>
    <a href="<?= APP_URL ?>sobre-nosotros.php" class="main-nav-item">Sobre Nosotros</a>
    <?php if (!$logueado): ?>
        <a href="<?= APP_URL ?>login.php" class="main-nav-item">Iniciar sesion</a>
    <?php else: ?>
        <a href="<?= APP_URL ?>pages/orders.php" class="main-nav-item">Ordenes</a>
        <a href="<?= APP_URL ?>pages/comandas.php" class="main-nav-item">Comandas</a>
        <?php // El rol comandas solo opera la pantalla de cocina (KDS), no caja
        if ($rolActual !== 'comandas'): ?>
            <a href="<?= APP_URL ?>pages/ventas.php" class="main-nav-item">Diario de Ventas</a>
        <?php endif; ?>
        <?php if ($rolActual === 'supervisor' || $rolActual === 'gerente'): ?>
            <a href="<?= APP_URL ?>pages/secciones.php" class="main-nav-item">Secciones</a>
            <a href="<?= APP_URL ?>pages/inventario.php" class="main-nav-item">Inventario</a>
            <a href="<?= APP_URL ?>pages/reportes.php" class="main-nav-item">Reportes</a>
        <?php endif; ?>
    <?php endif; ?>
</nav>

<?php
use MiPedido\Core\Auth;

$usuario = Auth::user();
$publicPage = $publicPage ?? false;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'MiPedido') ?> · <?= e(RESTAURANT['name']) ?></title>
    <meta name="description" content="<?= e(RESTAURANT['description']) ?>">
    <link rel="stylesheet" href="<?= CSS_URL ?>/main.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>/layout.css">
    <?php foreach ($styles ?? [] as $style): ?>
        <link rel="stylesheet" href="<?= CSS_URL ?>/<?= e($style) ?>">
    <?php endforeach; ?>
    <?php if (!empty($refresh)): ?>
        <meta http-equiv="refresh" content="<?= (int) $refresh ?>">
    <?php endif; ?>
</head>
<body class="<?= e(trim(($publicPage ? 'public-page-body ' : '') . ($bodyClass ?? ''))) ?>">

<header class="site-banner">
    <a href="<?= url('home.php') ?>" class="brand-logo-link">
        <img src="<?= img(RESTAURANT['logo']) ?>" alt="Logo <?= e(RESTAURANT['name']) ?>" class="brand-logo-img">
        <span class="brand-logo-text">Mi<span class="dot-pink">Pedido</span></span>
    </a>

    <div class="banner-right">
        <a href="<?= e(RESTAURANT['google']) ?>" target="_blank" rel="noopener" class="banner-icon" title="Buscar en Google">Google</a>
        <a href="<?= e(RESTAURANT['facebook']) ?>" target="_blank" rel="noopener" class="banner-icon" title="Facebook">Facebook</a>
        <a href="<?= e(RESTAURANT['instagram']) ?>" target="_blank" rel="noopener" class="banner-icon" title="Instagram">Instagram</a>

        <?php if ($usuario !== null): ?>
            <span class="banner-user">
                <strong><?= e($usuario['nombre']) ?></strong> · <?= e(Auth::roleLabel()) ?>
                <?php if ($usuario['seccion'] !== null): ?> · <?= e($usuario['seccion']) ?><?php endif; ?>
            </span>
            <a href="<?= url('logout.php') ?>" class="btn-logout-top">Salir</a>
        <?php else: ?>
            <a href="<?= url('login.php') ?>" class="btn-logout-top">Iniciar sesión</a>
        <?php endif; ?>
    </div>
</header>

<nav class="main-nav">
    <a href="<?= url('home.php') ?>" class="main-nav-item <?= ($active ?? '') === 'home' ? 'active' : '' ?>">Inicio</a>
    <a href="<?= url('sobre-nosotros.php') ?>" class="main-nav-item <?= ($active ?? '') === 'about' ? 'active' : '' ?>">Sobre nosotros</a>

    <?php if ($usuario !== null): ?>
        <?php if (Auth::can(['gerente', 'supervisor', 'cashier'])): ?>
            <a href="<?= url('pedidos.php') ?>" class="main-nav-item <?= ($active ?? '') === 'pedidos' ? 'active' : '' ?>">Pedidos</a>
        <?php endif; ?>
        <a href="<?= url('comandas.php') ?>" class="main-nav-item <?= ($active ?? '') === 'comandas' ? 'active' : '' ?>">Comandas</a>
        <?php if (Auth::can(['gerente', 'supervisor', 'cashier'])): ?>
            <a href="<?= url('ventas.php') ?>" class="main-nav-item <?= ($active ?? '') === 'ventas' ? 'active' : '' ?>">Ventas</a>
        <?php endif; ?>
        <?php if (Auth::can(['gerente', 'supervisor'])): ?>
            <a href="<?= url('secciones.php') ?>" class="main-nav-item <?= ($active ?? '') === 'secciones' ? 'active' : '' ?>">Secciones</a>
            <a href="<?= url('inventario.php') ?>" class="main-nav-item <?= ($active ?? '') === 'inventario' ? 'active' : '' ?>">Inventario</a>
        <?php endif; ?>
    <?php else: ?>
        <a href="<?= url('login.php') ?>" class="main-nav-item <?= ($active ?? '') === 'login' ? 'active' : '' ?>">Iniciar sesión</a>
    <?php endif; ?>
</nav>

<main class="<?= $publicPage ? 'public-main' : 'main-content' ?>" style="<?= e($mainStyle ?? 'min-height:auto') ?>">
    <?php if ($mensaje = flash('success')): ?>
        <div class="alert-box alert-success">✅ <?= e($mensaje) ?></div>
    <?php endif; ?>
    <?php if ($mensaje = flash('error')): ?>
        <div class="alert-box alert-error">⚠ <?= e($mensaje) ?></div>
    <?php endif; ?>

<?php
/**
 * Vista de sobre-nosotros.php — Tarjetas del equipo de desarrollo.
 * Variables recibidas: $equipo (array de integrantes).
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sobre Nosotros · Restaurante MaLu</title>
    <link rel="stylesheet" href="<?= CSS_URL ?>main.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>layout.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>sobre-nosotros.css">
</head>
<body class="public-page-body">

    <?php require __DIR__ . '/../includes/header.php'; ?>

    <main class="public-main">
        <section class="team-intro">
            <h1>Sobre Nosotros</h1>
            <p>Somos el equipo de desarrollo detras de <strong>MiPedido</strong>, el sistema de toma de pedidos
               creado para el Restaurante MaLu como Proyecto Semestral de Programacion de Software II.</p>
        </section>

        <section class="team-grid">
            <?php foreach ($equipo as $u): ?>
                <article class="team-card">
                    <img src="<?= IMG_URL . htmlspecialchars($u['foto']) ?>"
                         alt="Foto de <?= htmlspecialchars($u['nombre']) ?>"
                         class="team-photo">
                    <h3><?= htmlspecialchars($u['nombre']) ?></h3>
                    <div class="team-role"><?= htmlspecialchars(strtoupper($u['rol'])) ?></div>
                    <div class="team-meta">Cedula: <?= htmlspecialchars($u['cedula']) ?></div>
                    <div class="team-meta">Carrera: <?= htmlspecialchars($u['carrera']) ?></div>
                    <p class="team-resumen"><?= htmlspecialchars($u['resumen']) ?></p>
                </article>
            <?php endforeach; ?>
        </section>
    </main>

    <?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>

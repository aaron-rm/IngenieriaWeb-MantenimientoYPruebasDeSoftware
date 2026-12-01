<?php
/**
 * plantilla.php — Plantilla HTML compartida por las páginas de error HTTP (404, 419, 500).
 * Roles: pública.
 * Acciones: envía el código de estado HTTP ($codigoError) y muestra el mensaje escapado.
 */
require_once __DIR__ . '/../includes/config.php';
http_response_code($codigoError ?? 500);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) ($tituloError ?? 'Error')) ?> · MiPedido</title>
    <link rel="stylesheet" href="<?= CSS_URL ?>main.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>layout.css">
</head>
<body>
<?php require __DIR__ . '/../includes/header.php'; ?>
<main class="main-content" style="min-height:auto">
    <section class="card" style="text-align:center;padding:48px 24px;max-width:520px;margin:40px auto">
        <h1 class="page-title"><?= (int) ($codigoError ?? 500) ?></h1>
        <p class="text-muted" style="margin:12px 0 24px"><?= htmlspecialchars((string) ($mensajeError ?? '')) ?></p>
        <a href="<?= APP_URL ?>home.php" class="btn-primary" style="text-decoration:none;display:inline-block">Volver al inicio</a>
    </section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>

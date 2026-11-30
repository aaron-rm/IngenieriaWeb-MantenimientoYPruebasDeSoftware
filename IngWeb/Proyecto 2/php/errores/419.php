<?php
/**
 * 419.php — Pagina de error HTTP 419 (Sesion expirada o token CSRF invalido).
 *
 * Roles: Publica / cualquier usuario.
 * Acciones POST/GET: Ninguna.
 * Dependencias: includes/config.php, includes/header.php e includes/footer.php.
 */

require_once __DIR__ . '/../includes/config.php';
http_response_code(419);
$mensajeError = $message ?? 'La sesion expiro. Recarga la pagina e intenta de nuevo.';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>419 Sesion expirada · MiPedido</title>
    <link rel="stylesheet" href="<?= CSS_URL ?>main.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>layout.css">
</head>
<body>

<?php require __DIR__ . '/../includes/header.php'; ?>

<main class="main-content" style="min-height:auto">
    <section class="card" style="text-align:center;padding:48px 24px;max-width:520px;margin:40px auto">
        <h1 class="page-title">419</h1>
        <p class="text-muted" style="margin:12px 0 24px"><?= htmlspecialchars((string) $mensajeError) ?></p>
        <a href="<?= APP_URL ?>home.php" class="btn-primary" style="text-decoration:none;display:inline-block">Volver al inicio</a>
    </section>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>

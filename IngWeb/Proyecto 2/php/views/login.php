<?php
/**
 * Vista de login.php — Formulario de inicio de sesion.
 * Variables recibidas: $error (string|null).
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesion · MiPedido</title>
    <link rel="stylesheet" href="<?= CSS_URL ?>main.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>layout.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>login.css">
</head>
<body class="login-body">
  <?php require __DIR__ . '/../includes/header.php'; ?>


  <div class="login-wrapper" style="grid-template-areas:'brand brand' 'card card'; grid-template-columns:1fr;">

    <div class="login-brand">
      <br>
    </div>

    <div class="login-card" style="max-width:420px;margin:0 auto;">
      <div class="card-logo">
        <div class="card-logo-text"><em>MiPedido<span class="dot">.</span></em></div>
        <div class="card-logo-sub">Restaurante MaLu</div>
      </div>

      <?php if ($error !== null): ?>
        <div class="alert-box alert-error">⚠ <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
      <?php endif; ?>

      <!-- Formulario con letra/color distinto al body (ver login.css .field-group) -->
      <form method="post" action="login.php">
        <?= csrf_field() ?>
        <div class="field-group">
          <label for="usuario">Usuario · <span class="label-en">User</span></label>
          <input type="email" id="usuario" name="usuario" placeholder="usuario@malu.com" required>
        </div>
        <div class="field-group">
          <label for="password">Contrasena · <span class="label-en">Password</span></label>
          <input type="password" id="password" name="password" placeholder="********" required>
        </div>
        <label class="field-group" style="display:flex;align-items:center;gap:8px;font-size:13px">
          <input type="checkbox" name="recordarme" value="1"> Recordarme en este equipo
        </label>
        <button type="submit" class="btn-signin">Entrar · Sign in</button>
      </form>

      <p class="text-xs text-muted" style="margin-top:14px;text-align:center">
        ¿Aun no tienes cuenta? Contacta al Gerente General o al Supervisor.
      </p>
    </div>

  </div>
</body>
</html>

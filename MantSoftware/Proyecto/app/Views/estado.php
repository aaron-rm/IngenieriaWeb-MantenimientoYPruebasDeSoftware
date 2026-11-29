<section class="login-wrapper" style="grid-template-areas:'brand brand' 'card card';grid-template-columns:1fr;">
    <div class="login-card" style="max-width:640px;margin:0 auto;">
        <div class="card-logo">
            <div class="card-logo-text"><em>MiPedido<span class="dot">.</span></em></div>
            <div class="card-logo-sub">Estado del sistema</div>
        </div>

        <div class="alert-box <?= $conectada ? 'alert-success' : 'alert-error' ?>">
            <?= $conectada ? '✅ La base de datos responde correctamente.' : '⚠ No se pudo conectar a la base de datos.' ?>
        </div>

        <?php if ($error !== null): ?>
            <p class="text-xs text-muted" style="margin:0 0 14px"><?= e($error) ?></p>
        <?php endif; ?>

        <table class="data-table" style="width:100%;font-size:13px">
            <tbody>
                <tr><th style="text-align:left">PHP</th><td><?= e(PHP_VERSION) ?></td></tr>
                <tr><th style="text-align:left">Entorno</th><td><?= e(APP_ENV) ?></td></tr>
                <tr><th style="text-align:left">Host MySQL</th><td><?= e($config['host'] ?: '(vacío)') ?></td></tr>
                <tr><th style="text-align:left">Puerto</th><td><?= e($config['port'] ?: '(vacío)') ?></td></tr>
                <tr><th style="text-align:left">Base de datos</th><td><?= e($config['name'] ?: '(vacía)') ?></td></tr>
                <tr><th style="text-align:left">Usuario</th><td><?= e($config['user'] ?: '(vacío)') ?></td></tr>
                <tr><th style="text-align:left">Tablas encontradas</th><td><?= e(implode(', ', $tablasEncontradas) ?: 'Ninguna') ?></td></tr>
            </tbody>
        </table>

        <p class="text-xs text-muted" style="margin-top:14px">
            Si faltan datos, revisa <code>config/database.local.php</code> o los secretos
            <code>DB_HOST</code>, <code>DB_PORT</code>, <code>DB_NAME</code>, <code>DB_USER</code> y
            <code>DB_PASS</code> del despliegue.
        </p>

        <p style="text-align:center;margin-top:18px">
            <a href="<?= url('home.php') ?>" class="btn-secondary">Volver al inicio</a>
        </p>
    </div>
</section>

<div class="login-wrapper" style="grid-template-areas:'brand brand' 'card card';grid-template-columns:1fr;">
    <div class="login-brand"><br></div>

    <div class="login-card" style="max-width:420px;margin:0 auto;">
        <div class="card-logo">
            <div class="card-logo-text"><em>MiPedido<span class="dot">.</span></em></div>
            <div class="card-logo-sub"><?= e(RESTAURANT['name']) ?></div>
        </div>

        <?php if (!empty($_GET['cerrado'])): ?>
            <div class="alert-box alert-success">Sesión cerrada correctamente.</div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div class="alert-box alert-error">⚠ <?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= url('login.php') ?>">
            <?= csrf_field() ?>

            <div class="field-group">
                <label for="email">Correo · <span class="label-en">Email</span></label>
                <input type="email" id="email" name="email" value="<?= e(old('email')) ?>" placeholder="usuario@malu.com" required autofocus>
            </div>

            <div class="field-group">
                <label for="password">Contraseña · <span class="label-en">Password</span></label>
                <input type="password" id="password" name="password" placeholder="********" required>
            </div>

            <label class="field-group" style="display:flex;align-items:center;gap:8px;font-size:13px">
                <input type="checkbox" name="recordarme" value="1"> Recordarme en este equipo
            </label>

            <button type="submit" class="btn-signin">Entrar · Sign in</button>
        </form>

        <p class="text-xs text-muted" style="margin-top:14px;text-align:center">
            Usuarios de prueba en el README · Contraseña: Malu2026*
        </p>
    </div>
</div>

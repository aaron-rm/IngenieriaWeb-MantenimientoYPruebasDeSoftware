</main>

<footer class="site-footer">
    <nav class="footer-nav">
        <a href="<?= url('home.php') ?>">Inicio</a>
        <span class="footer-sep">·</span>
        <a href="<?= url('sobre-nosotros.php') ?>">Sobre nosotros</a>
        <?php if (\MiPedido\Core\Auth::check()): ?>
            <span class="footer-sep">·</span>
            <a href="<?= url('logout.php') ?>" class="footer-logout">Cerrar sesión</a>
        <?php endif; ?>
    </nav>
    <p class="footer-copy"><?= e(RESTAURANT['copyright']) ?></p>
</footer>

<script src="<?= JS_URL ?>/app.js" defer></script>
</body>
</html>

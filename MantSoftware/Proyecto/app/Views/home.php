<section class="home-hero">
    <h1><?= e(RESTAURANT['hero']['title']) ?> · <span class="text-pink"><?= e(RESTAURANT['name']) ?></span></h1>
    <p><?= e(RESTAURANT['hero']['text']) ?></p>
    <?php if (\MiPedido\Core\Auth::check()): ?>
        <a href="<?= url(role_home()) ?>" class="btn-primary">Ir al sistema</a>
    <?php else: ?>
        <a href="<?= url('login.php') ?>" class="btn-primary">Iniciar sesión</a>
    <?php endif; ?>
</section>

<section class="home-news">
    <h2>Noticias y novedades</h2>
    <div class="news-grid">
        <?php foreach (RESTAURANT['news'] as $noticia): ?>
            <article class="news-card">
                <div class="news-badge <?= $noticia['badge'] === 'Video' ? 'news-badge-video' : '' ?>"><?= e($noticia['badge']) ?></div>
                <h3><?= e($noticia['title']) ?></h3>
                <p><?= e($noticia['text']) ?></p>
                <a href="<?= url($noticia['link']) ?>" class="news-link">Ver más →</a>
            </article>
        <?php endforeach; ?>
    </div>
</section>

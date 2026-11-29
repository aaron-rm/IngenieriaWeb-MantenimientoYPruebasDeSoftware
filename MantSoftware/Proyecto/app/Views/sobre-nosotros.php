<section class="team-intro">
    <h1><?= e(RESTAURANT['about']['title']) ?></h1>
    <p><?= e(RESTAURANT['about']['intro']) ?></p>
    <p><?= e(RESTAURANT['about']['text']) ?></p>
</section>

<?php if (!empty($errorEquipo)): ?>
    <div class="alert-box alert-error">⚠ <?= e($errorEquipo) ?></div>
<?php endif; ?>

<section class="team-grid">
    <?php foreach ($equipo as $integrante): ?>
        <article class="team-card">
            <img src="<?= img($integrante['foto']) ?>" alt="Foto de <?= e($integrante['nombre']) ?>" class="team-photo">
            <h3><?= e($integrante['nombre']) ?></h3>
            <div class="team-role"><?= e($integrante['rol']) ?></div>
            <div class="team-meta">Cédula: <?= e($integrante['cedula']) ?></div>
            <div class="team-meta">Carrera: <?= e($integrante['carrera']) ?></div>
            <p class="team-resumen"><?= e($integrante['resumen']) ?></p>
        </article>
    <?php endforeach; ?>
</section>

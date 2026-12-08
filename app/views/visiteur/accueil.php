<?php require __DIR__ . '/_header.php'; ?>

<section class="hero">
    <h1>Bienvenue à la bibliothèque</h1>
    <p class="sub">Parcourez le catalogue, découvrez les ouvrages et préparez vos prochaines lectures.</p>
    <div class="actions">
        <a class="btn" href="<?= escapeView($baseUrl) ?>catalogue">Explorer le catalogue</a>
        <a class="btn ghost" href="<?= escapeView($baseUrl) ?>informations">Informations pratiques</a>
    </div>
</section>

<?php renderFlashMessages($flashMessages); ?>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Quelques nouveautés</h2>
            <p class="sub"><?= (int) $nombreLivres ?> livre(s) au catalogue.</p>
        </div>
        <a class="btn ghost" href="<?= escapeView($baseUrl) ?>catalogue">Tout voir</a>
    </div>

    <?php if ($livresRecents === []): ?>
        <div class="notice">Aucun livre n'est encore disponible dans le catalogue.</div>
    <?php else: ?>
        <div class="book-grid">
            <?php foreach ($livresRecents as $livre): ?>
                <?php require __DIR__ . '/_carte-livre.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/_footer.php'; ?>

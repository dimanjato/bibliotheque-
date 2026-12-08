<?php require __DIR__ . '/_header.php'; ?>

<div class="page-head">
    <div>
        <h1>Catalogue des livres</h1>
        <p class="sub">Explorez les livres disponibles dans la bibliothèque.</p>
    </div>
</div>

<?php renderFlashMessages($flashMessages); ?>

<section class="panel">
    <form class="toolbar" method="get" action="<?= escapeView($baseUrl) ?>catalogue">
        <div class="search">
            <input type="search"
                   name="recherche"
                   data-filter
                   value="<?= escapeView($recherche) ?>"
                   placeholder="Rechercher par titre ou auteur..."
                   aria-label="Rechercher un livre">
        </div>

        <select name="idGenre" aria-label="Filtrer par genre">
            <option value="">Tous les genres</option>
            <?php foreach ($genres as $genre): ?>
                <option value="<?= (int) $genre['id'] ?>" <?= ($idGenre !== null && (int) $genre['id'] === $idGenre) ? 'selected' : '' ?>>
                    <?= escapeView((string) $genre['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button class="btn" type="submit">Rechercher</button>

        <?php if ($recherche !== '' || $idGenre !== null): ?>
            <a class="btn ghost" href="<?= escapeView($baseUrl) ?>catalogue">Réinitialiser</a>
        <?php endif; ?>
    </form>

    <?php if ($livres === []): ?>
        <div class="notice">Aucun livre ne correspond à votre recherche.</div>
    <?php else: ?>
        <div class="book-grid">
            <?php foreach ($livres as $livre): ?>
                <?php require __DIR__ . '/_carte-livre.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/_footer.php'; ?>

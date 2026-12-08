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
        <input type="hidden" name="perPage" value="<?= (int) $pagination['perPage'] ?>">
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

        <select name="idAuteur" aria-label="Filtrer par auteur">
            <option value="">Tous les auteurs</option>
            <?php foreach ($auteurs as $auteur): ?>
                <option value="<?= (int) $auteur['id'] ?>" <?= ($idAuteur !== null && (int) $auteur['id'] === $idAuteur) ? 'selected' : '' ?>>
                    <?= escapeView(trim((string) $auteur['prenom'] . ' ' . (string) $auteur['nom'])) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="disponibilite" aria-label="Filtrer par disponibilité">
            <option value="">Toutes disponibilités</option>
            <option value="disponible" <?= $disponibilite === 'disponible' ? 'selected' : '' ?>>Disponible</option>
            <option value="indisponible" <?= $disponibilite === 'indisponible' ? 'selected' : '' ?>>Indisponible</option>
        </select>

        <button class="btn" type="submit">Rechercher</button>

        <?php if ($recherche !== '' || $idGenre !== null || $idAuteur !== null || $disponibilite !== ''): ?>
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
        <?php require __DIR__ . '/../_partials/pagination.php'; ?>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/_footer.php'; ?>

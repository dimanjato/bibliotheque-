<?php require __DIR__ . '/../espace/_header.php'; ?>

<div class="page-head">
    <div>
        <h1>Référentiels du catalogue</h1>
        <p class="sub">Organisez les catégories, les genres et les emplacements physiques.</p>
    </div>
</div>

<?php renderFlashMessages($flashMessages); ?>

<section class="panel">
    <div class="panel-head">
        <h2>Catégories</h2>
    </div>
    <form method="post" action="<?= escapeView($baseUrl) ?>admin/catalogue/categories" class="filters">
        <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
        <div>
            <label for="nomCategorie">Nouvelle catégorie</label>
            <input id="nomCategorie" type="text" name="nomCategorie" required maxlength="120">
        </div>
        <button class="btn" type="submit">Ajouter</button>
    </form>

    <?php if ($categories === []): ?>
        <p class="empty-state">Aucune catégorie enregistrée.</p>
    <?php else: ?>
        <div class="exemplaire-list">
            <?php foreach ($paginationCategories['items'] as $categorie): ?>
                <div class="exemplaire-row">
                    <form method="post" action="<?= escapeView($baseUrl) ?>admin/catalogue/categories/<?= (int) $categorie['id'] ?>"
                          class="exemplaire-form">
                        <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                        <div>
                            <label for="categorie-<?= (int) $categorie['id'] ?>">Nom</label>
                            <input id="categorie-<?= (int) $categorie['id'] ?>" type="text" name="nomCategorie" required
                                   maxlength="120" value="<?= escapeView((string) $categorie['nom']) ?>">
                        </div>
                        <button class="btn small" type="submit">Modifier</button>
                    </form>
                    <form method="post" action="<?= escapeView($baseUrl) ?>admin/catalogue/categories/<?= (int) $categorie['id'] ?>/supprimer"
                          onsubmit="return confirm('Supprimer cette catégorie ?');">
                        <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                        <button class="btn danger small" type="submit">Supprimer</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
        <?php $pagination = $paginationCategories; require __DIR__ . '/../_partials/pagination.php'; ?>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Genres</h2>
    <?php if ($categories !== []): ?>
        <form method="post" action="<?= escapeView($baseUrl) ?>admin/catalogue/genres" class="filters">
            <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
            <div>
                <label for="nomGenre">Nouveau genre</label>
                <input id="nomGenre" type="text" name="nomGenre" required maxlength="100">
            </div>
            <div>
                <label for="idCategorieNouveauGenre">Catégorie</label>
                <select id="idCategorieNouveauGenre" name="idCategorie" required>
                    <?php foreach ($categories as $categorie): ?>
                        <option value="<?= (int) $categorie['id'] ?>"><?= escapeView((string) $categorie['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn" type="submit">Ajouter</button>
        </form>
    <?php else: ?>
        <p class="empty-state">Créez d'abord une catégorie pour ajouter des genres.</p>
    <?php endif; ?>

    <?php if ($genres === []): ?>
        <p class="empty-state">Aucun genre enregistré.</p>
    <?php else: ?>
        <div class="exemplaire-list">
            <?php foreach ($paginationGenres['items'] as $genre): ?>
                <div class="exemplaire-row">
                    <form method="post" action="<?= escapeView($baseUrl) ?>admin/catalogue/genres/<?= (int) $genre['id'] ?>"
                          class="exemplaire-form">
                        <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                        <div>
                            <label for="genre-<?= (int) $genre['id'] ?>">Genre</label>
                            <input id="genre-<?= (int) $genre['id'] ?>" type="text" name="nomGenre" required maxlength="100"
                                   value="<?= escapeView((string) $genre['nom']) ?>">
                        </div>
                        <div>
                            <label for="categorie-genre-<?= (int) $genre['id'] ?>">Catégorie</label>
                            <select id="categorie-genre-<?= (int) $genre['id'] ?>" name="idCategorie" required>
                                <?php foreach ($categories as $categorie): ?>
                                    <option value="<?= (int) $categorie['id'] ?>"
                                        <?= (int) $genre['id_categorie'] === (int) $categorie['id'] ? 'selected' : '' ?>>
                                        <?= escapeView((string) $categorie['nom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button class="btn small" type="submit">Modifier</button>
                    </form>
                    <form method="post" action="<?= escapeView($baseUrl) ?>admin/catalogue/genres/<?= (int) $genre['id'] ?>/supprimer"
                          onsubmit="return confirm('Supprimer ce genre ?');">
                        <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                        <button class="btn danger small" type="submit">Supprimer</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
        <?php $pagination = $paginationGenres; require __DIR__ . '/../_partials/pagination.php'; ?>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Rayons et emplacements</h2>
    <form method="post" action="<?= escapeView($baseUrl) ?>admin/catalogue/rayons" class="filters">
        <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
        <div>
            <label for="nomRayon">Nouvel emplacement</label>
            <input id="nomRayon" type="text" name="nomRayon" required maxlength="120" placeholder="Ex. Rayon A - Étagère 1">
        </div>
        <button class="btn" type="submit">Ajouter</button>
    </form>

    <?php if ($rayons === []): ?>
        <p class="empty-state">Aucun emplacement enregistré.</p>
    <?php else: ?>
        <div class="exemplaire-list">
            <?php foreach ($paginationRayons['items'] as $rayon): ?>
                <div class="exemplaire-row">
                    <form method="post" action="<?= escapeView($baseUrl) ?>admin/catalogue/rayons/<?= (int) $rayon['id'] ?>"
                          class="exemplaire-form">
                        <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                        <div>
                            <label for="rayon-<?= (int) $rayon['id'] ?>">Emplacement</label>
                            <input id="rayon-<?= (int) $rayon['id'] ?>" type="text" name="nomRayon" required maxlength="120"
                                   value="<?= escapeView((string) $rayon['nom']) ?>">
                        </div>
                        <button class="btn small" type="submit">Modifier</button>
                    </form>
                    <form method="post" action="<?= escapeView($baseUrl) ?>admin/catalogue/rayons/<?= (int) $rayon['id'] ?>/supprimer"
                          onsubmit="return confirm('Supprimer cet emplacement ?');">
                        <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                        <button class="btn danger small" type="submit">Supprimer</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
        <?php $pagination = $paginationRayons; require __DIR__ . '/../_partials/pagination.php'; ?>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../espace/_footer.php'; ?>

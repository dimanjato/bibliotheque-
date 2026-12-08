<?php require __DIR__ . '/../espace/_header.php'; ?>

<div class="page-head">
    <div>
        <h1>Mes favoris</h1>
        <p class="sub">Retrouvez les livres que vous souhaitez lire plus tard.</p>
    </div>
    <a class="btn ghost" href="<?= escapeView($baseUrl) ?>catalogue">← Catalogue</a>
</div>

<?php renderFlashMessages($flashMessages); ?>

<?php if ($favoris === []): ?>
    <div class="panel">
        <p class="empty-state">Vous n'avez pas encore de favori. Ajoutez-en depuis la fiche d'un livre.</p>
    </div>
<?php else: ?>
    <div class="book-grid">
        <?php foreach ($favoris as $favori): ?>
            <article class="book-card">
                <div class="book-cover">
                    <?php if (hasCouverture($favori)): ?>
                        <img src="<?= escapeView(getUrlCouverture($baseUrl, (int) $favori['id'])) ?>"
                             alt="Couverture de <?= escapeView((string) $favori['titre']) ?>">
                    <?php else: ?>
                        📖
                    <?php endif; ?>
                </div>
                <div class="book-body">
                    <h3><?= escapeView((string) $favori['titre']) ?></h3>
                    <p><?= escapeView(getAuteurNomComplet($favori)) ?></p>
                    <p class="muted"><?= escapeView((string) ($favori['genre_nom'] ?? '')) ?></p>
                </div>
                <div class="book-actions">
                    <a class="btn small" href="<?= escapeView($baseUrl) ?>catalogue/<?= (int) $favori['id'] ?>">Voir la fiche</a>
                    <form method="post" action="<?= escapeView($baseUrl) ?>utilisateur/favoris/supprimer/<?= (int) $favori['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                        <button class="btn ghost small" type="submit">Retirer</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php require __DIR__ . '/../_partials/pagination.php'; ?>
<?php endif; ?>

<?php require __DIR__ . '/../espace/_footer.php'; ?>

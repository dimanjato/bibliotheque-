<article class="book" data-searchable>
    <?php if (hasCouverture($livre)): ?>
        <img class="cover-img"
             src="<?= escapeView(getUrlCouverture($baseUrl, (int) $livre['id'])) ?>"
             alt="Couverture de <?= escapeView((string) $livre['titre']) ?>"
             loading="lazy">
    <?php else: ?>
        <div class="cover">📖</div>
    <?php endif; ?>

    <div class="book-body">
        <h3><?= escapeView((string) $livre['titre']) ?></h3>
        <p><?= escapeView(getAuteurNomComplet($livre)) ?></p>
        <p>
            <?= escapeView((string) ($livre['genre_nom'] ?? '')) ?>
            <?php if (!empty($livre['annee_pub'])): ?>
                · <?= (int) $livre['annee_pub'] ?>
            <?php endif; ?>
        </p>

        <?php if ((int) ($livre['est_emprunte'] ?? 0) === 1): ?>
            <span class="pill orange">Emprunté</span>
        <?php else: ?>
            <span class="pill green">Disponible</span>
        <?php endif; ?>

        <div class="actions">
            <a class="btn secondary" href="<?= escapeView($baseUrl) ?>catalogue/<?= (int) $livre['id'] ?>">Voir le détail</a>
        </div>
    </div>
</article>

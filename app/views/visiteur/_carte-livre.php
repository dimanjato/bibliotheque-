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

        <?php if (($livre['statut_disponibilite'] ?? '') === 'reserve'): ?>
            <span class="pill orange">Réservé</span>
        <?php elseif (($livre['statut_disponibilite'] ?? '') === 'emprunte'): ?>
            <span class="pill orange">Emprunté</span>
        <?php elseif (($livre['statut_disponibilite'] ?? '') === 'disponible'): ?>
            <span class="pill green">Disponible</span>
        <?php else: ?>
            <span class="pill gray">Indisponible</span>
        <?php endif; ?>

        <div class="actions">
            <a class="btn secondary" href="<?= escapeView($baseUrl) ?>catalogue/<?= (int) $livre['id'] ?>">Voir le détail</a>
            <?php if (
                $roleUtilisateur === 'Utilisateur'
                && $statutUtilisateur === 'actif'
                && (int) ($livre['nombre_exemplaires_disponibles'] ?? 0) > 0
            ): ?>
                <?php if (in_array((int) $livre['id'], $idsPanier ?? [], true)): ?>
                    <a class="btn ghost" href="<?= escapeView($baseUrl) ?>utilisateur/panier">Dans le panier</a>
                <?php else: ?>
                    <form method="post" action="<?= escapeView($baseUrl) ?>utilisateur/panier/ajouter">
                        <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                        <input type="hidden" name="idLivre" value="<?= (int) $livre['id'] ?>">
                        <button class="btn" type="submit">Ajouter au panier</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</article>

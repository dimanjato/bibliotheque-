<?php require __DIR__ . '/_header.php'; ?>

<div class="page-head">
    <div>
        <h1>Détail du livre</h1>
        <p class="sub">Consultez les informations et la disponibilité.</p>
    </div>
    <a class="btn ghost" href="<?= escapeView($baseUrl) ?>catalogue">← Retour au catalogue</a>
</div>

<?php renderFlashMessages($flashMessages); ?>

<section class="panel">
    <div class="detail-layout">
        <div class="detail-cover">
            <?php if (hasCouverture($livre)): ?>
                <img class="detail-cover-img"
                     src="<?= escapeView(getUrlCouverture($baseUrl, (int) $livre['id'])) ?>"
                     alt="Couverture de <?= escapeView((string) $livre['titre']) ?>">
            <?php else: ?>
                📖
            <?php endif; ?>
        </div>

        <div>
            <?php if ((int) ($livre['est_emprunte'] ?? 0) === 1): ?>
                <span class="pill orange">Emprunté</span>
            <?php else: ?>
                <span class="pill green">Disponible</span>
            <?php endif; ?>

            <h2 class="detail-title"><?= escapeView((string) $livre['titre']) ?></h2>
            <p class="sub">
                <?= escapeView(getAuteurNomComplet($livre)) ?>
                · <?= escapeView((string) ($livre['genre_nom'] ?? '')) ?>
                <?php if (!empty($livre['annee_pub'])): ?>
                    · <?= (int) $livre['annee_pub'] ?>
                <?php endif; ?>
            </p>

            <?php if (!empty($livre['editeur_nom'])): ?>
                <p><b>Éditeur :</b> <?= escapeView((string) $livre['editeur_nom']) ?></p>
            <?php endif; ?>

            <h3>Résumé</h3>
            <p class="detail-resume"><?= nl2br(escapeView((string) ($livre['resume'] ?? 'Résumé indisponible.'))) ?></p>

            <?php if ($estConnecte): ?>
                <div class="notice">L'emprunt en ligne sera bientôt disponible pour les membres.</div>
            <?php else: ?>
                <div class="notice">La réservation et l'emprunt sont réservés aux membres connectés.</div>
                <a class="btn" href="<?= escapeView($baseUrl) ?>connexion">Se connecter pour emprunter</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/_footer.php'; ?>

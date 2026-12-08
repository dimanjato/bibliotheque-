<?php require __DIR__ . '/_header.php'; ?>
<?php require_once __DIR__ . '/../espace/_helpers.php'; ?>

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
                <?php if (($statutUtilisateur ?? '') !== 'actif'): ?>
                    <div class="notice">
                        Votre compte est en attente de validation : l'emprunt sera disponible après accord d'un bibliothécaire.
                    </div>
                <?php elseif ($aDejaEmprunte): ?>
                    <div class="notice">Vous avez déjà une demande ou un emprunt en cours pour ce livre.</div>
                    <a class="btn ghost" href="<?= escapeView($baseUrl) ?>utilisateur/emprunts">Voir mes emprunts</a>
                <?php elseif ($peutEmprunter): ?>
                    <form method="post" action="<?= escapeView($baseUrl) ?>utilisateur/emprunts" class="detail-action">
                        <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                        <input type="hidden" name="idLivre" value="<?= (int) $livre['id'] ?>">
                        <button class="btn" type="submit">Demander cet emprunt</button>
                    </form>
                    <div class="notice">La demande devra être validée par un bibliothécaire.</div>
                <?php else: ?>
                    <div class="notice">Aucun exemplaire n'est disponible pour le moment.</div>
                <?php endif; ?>

                <form method="post"
                      action="<?= escapeView($baseUrl) ?><?= $estFavori ? 'utilisateur/favoris/supprimer/' . (int) $livre['id'] : 'utilisateur/favoris' ?>"
                      class="detail-action">
                    <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                    <?php if (!$estFavori): ?>
                        <input type="hidden" name="idLivre" value="<?= (int) $livre['id'] ?>">
                    <?php endif; ?>
                    <button class="btn <?= $estFavori ? 'ghost' : 'secondary' ?>" type="submit">
                        <?= $estFavori ? '★ Retirer des favoris' : '☆ Ajouter aux favoris' ?>
                    </button>
                </form>
            <?php else: ?>
                <div class="notice">La réservation et l'emprunt sont réservés aux membres connectés.</div>
                <a class="btn" href="<?= escapeView($baseUrl) ?>connexion">Se connecter pour emprunter</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="panel">
    <div class="panel-head">
        <h2>Avis des lecteurs</h2>
        <?php if ($moyenneNotes !== null): ?>
            <span class="pill green">
                ★ <?= escapeView(number_format((float) $moyenneNotes, 1, ',', ' ')) ?>/5
            </span>
        <?php endif; ?>
    </div>

    <?php if ($avis === []): ?>
        <p class="empty-state">Aucun avis pour le moment.</p>
    <?php else: ?>
        <div class="avis-list">
            <?php foreach ($avis as $avisLivre): ?>
                <article class="avis-item">
                    <div class="avis-head">
                        <strong><?= escapeView((string) $avisLivre['utilisateur_nom']) ?></strong>
                        <span class="avis-stars">
                            <?= str_repeat('★', (int) $avisLivre['note']) . str_repeat('☆', 5 - (int) $avisLivre['note']) ?>
                        </span>
                        <span class="muted"><?= escapeView(formatDateFr($avisLivre['cree_le'] ?? null)) ?></span>
                    </div>
                    <?php if (!empty($avisLivre['commentaire'])): ?>
                        <p><?= nl2br(escapeView((string) $avisLivre['commentaire'])) ?></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
        <?php $pagination = $paginationAvis; require __DIR__ . '/../_partials/pagination.php'; ?>
    <?php endif; ?>

    <?php if ($estConnecte): ?>
        <hr class="separator">
        <h3><?= $avisUtilisateur === null ? 'Laisser un avis' : 'Modifier mon avis' ?></h3>
        <form method="post" action="<?= escapeView($baseUrl) ?>utilisateur/avis" class="form">
            <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
            <input type="hidden" name="idLivre" value="<?= (int) $livre['id'] ?>">

            <label for="note">Note</label>
            <select id="note" name="note" required>
                <?php for ($note = 5; $note >= 1; $note--): ?>
                    <option value="<?= $note ?>" <?= (int) ($avisUtilisateur['note'] ?? 0) === $note ? 'selected' : '' ?>>
                        <?= $note ?> étoile<?= $note > 1 ? 's' : '' ?>
                    </option>
                <?php endfor; ?>
            </select>

            <label for="commentaire">Commentaire</label>
            <textarea id="commentaire" name="commentaire" rows="4"><?= escapeView((string) ($avisUtilisateur['commentaire'] ?? '')) ?></textarea>

            <button class="btn" type="submit">Enregistrer mon avis</button>
        </form>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/_footer.php'; ?>

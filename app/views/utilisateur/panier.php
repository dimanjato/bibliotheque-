<?php require __DIR__ . '/../espace/_header.php'; ?>

<div class="page-head">
    <div>
        <h1>Mon panier d’emprunt</h1>
        <p class="sub">Regroupez plusieurs livres dans une seule demande.</p>
    </div>
    <a class="btn ghost" href="<?= escapeView($baseUrl) ?>catalogue">← Continuer dans le catalogue</a>
</div>

<?php renderFlashMessages($flashMessages); ?>

<section class="panel">
    <h2>Livres sélectionnés (<?= count($livresPanier) ?>)</h2>
    <?php if ($livresPanier === []): ?>
        <p class="empty-state">Votre panier est vide. Ajoutez des livres depuis le catalogue.</p>
    <?php else: ?>
        <?php $tousDisponibles = true; ?>
        <div class="panier-liste">
            <?php foreach ($livresPanier as $lignePanier): ?>
                <?php
                $livrePanier = $lignePanier['livre'];
                if (!$lignePanier['disponible']) {
                    $tousDisponibles = false;
                }
                ?>
                <article class="panier-ligne">
                    <div>
                        <?php if ($livrePanier !== null): ?>
                            <strong><?= escapeView((string) $livrePanier['titre']) ?></strong>
                            <span class="muted"><?= escapeView(getAuteurNomComplet($livrePanier)) ?></span>
                            <?php if ($lignePanier['disponible']): ?>
                                <span class="pill green">Disponible</span>
                            <?php else: ?>
                                <span class="pill orange">
                                    <?= ($livrePanier['statut_disponibilite'] ?? '') === 'reserve' ? 'Réservé' : 'Indisponible' ?>
                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            <strong>Livre introuvable</strong>
                            <span class="muted">Retirez-le du panier pour continuer.</span>
                        <?php endif; ?>
                    </div>
                    <form method="post" action="<?= escapeView($baseUrl) ?>utilisateur/panier/retirer">
                        <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                        <input type="hidden" name="idLivre" value="<?= (int) $lignePanier['id'] ?>">
                        <button class="btn ghost small" type="submit">Retirer</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="notice panier-notice">
            Durée prévue : <?= (int) $dureeEmpruntJours ?> jours.
            Limite : <?= (int) $quotaEmprunts ?> livres ouverts par membre.
        </div>

        <?php if ($tousDisponibles): ?>
            <form method="post"
                  action="<?= escapeView($baseUrl) ?>utilisateur/emprunts"
                  data-reglement-form>
                <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                <button class="btn" type="button" data-open-reglement>
                    Envoyer la demande d’emprunt
                </button>
                <dialog class="modal-reglement">
                    <h2>Règlement des emprunts</h2>
                    <p>Avant d’envoyer votre demande, veuillez lire et accepter ces règles :</p>
                    <ul>
                        <li>Le silence est demandé dans les espaces de lecture.</li>
                        <li>Les documents doivent être rendus dans l’état où ils ont été prêtés.</li>
                        <li>La nourriture et les boissons sont interdites près des rayonnages.</li>
                        <li>La durée prévue est de <?= (int) $dureeEmpruntJours ?> jours par emprunt.</li>
                        <li>Le quota est limité à <?= (int) $quotaEmprunts ?> livres ouverts par membre.</li>
                        <li>Tout retard peut entraîner une suspension temporaire; la pénalité est de <?= escapeView(formatMontant((float) $penaliteParJour)) ?> par jour.</li>
                        <li>La demande reste réservée jusqu’à sa validation par un bibliothécaire.</li>
                    </ul>
                    <label class="checkbox">
                        <input type="checkbox" name="accepterReglement" value="1" required>
                        J’ai lu et j’accepte le règlement des emprunts.
                    </label>
                    <div class="actions-row">
                        <button class="btn ghost" type="button" data-close-reglement>Retour</button>
                        <button class="btn" type="submit">Accepter et envoyer</button>
                    </div>
                </dialog>
            </form>
        <?php else: ?>
            <div class="alert alert-error panier-erreur">
                Un ou plusieurs livres ne sont plus disponibles. Retirez-les avant d’envoyer la demande.
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../espace/_footer.php'; ?>

<?php require __DIR__ . '/../espace/_header.php'; ?>

<div class="page-head">
    <div>
        <h1><?= escapeView($titrePage) ?></h1>
        <p class="sub">Suivez vos demandes, prolongez un emprunt ou annulez une demande en attente.</p>
    </div>
    <a class="btn ghost" href="<?= escapeView($baseUrl) ?>catalogue">← Catalogue</a>
</div>

<?php renderFlashMessages($flashMessages); ?>

<?php foreach ($alertesEmprunts as $alerteEmprunt): ?>
    <div class="alert alert-success" role="status">
        Votre demande pour « <?= escapeView((string) $alerteEmprunt['titres_livres']) ?> » a été validée par un bibliothécaire.
    </div>
<?php endforeach; ?>

<section class="panel">
    <h2><?= !empty($filtreRetard) ? 'Emprunts en retard' : 'En cours et en attente' ?></h2>

    <?php if (!empty($filtreRetard)): ?>
        <p class="sub">Cette liste est calculée selon la date de retour enregistrée en base.</p>
        <a class="btn ghost small" href="<?= escapeView($baseUrl) ?>utilisateur/emprunts">Afficher tous mes emprunts</a>
    <?php endif; ?>

    <?php if ($empruntsEnCours === []): ?>
        <p class="empty-state">Aucun emprunt actif.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Livre</th>
                        <th>Statut</th>
                        <th>Échéance</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($empruntsEnCours as $emprunt): ?>
                        <?php $peutProlonger = $emprunt['statut'] === 'en_cours' && (int) $emprunt['nombre_renouvellements'] < (int) $maxRenouvellements; ?>
                        <tr>
                            <td>
                                <ul class="loan-books">
                                    <?php foreach ($emprunt['livres'] as $livreEmprunte): ?>
                                        <li>
                                            <a href="<?= escapeView($baseUrl) ?>catalogue/<?= (int) $livreEmprunte['id_livre'] ?>">
                                                <?= escapeView((string) $livreEmprunte['titre']) ?>
                                            </a>
                                            <?php if (!empty($livreEmprunte['code_inventaire'])): ?>
                                                <span class="muted"><?= escapeView((string) $livreEmprunte['code_inventaire']) ?></span>
                                            <?php endif; ?>
                                            <?php if ($livreEmprunte['statut_livre'] === 'rendu'): ?>
                                                <?php renderStatutEmprunt('rendu'); ?>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </td>
                            <td><?php renderStatutEmprunt((string) $emprunt['statut']); ?></td>
                            <td><?= escapeView(formatDateFr($emprunt['date_retour_prevue'] ?? null)) ?></td>
                            <td>
                                <div class="actions-row">
                                    <?php if ($peutProlonger): ?>
                                        <form method="post" action="<?= escapeView($baseUrl) ?>utilisateur/emprunts/<?= (int) $emprunt['id'] ?>/prolonger">
                                            <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                                            <button class="btn secondary small" type="submit">Prolonger</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($emprunt['statut'] === 'en_attente'): ?>
                                        <form method="post" action="<?= escapeView($baseUrl) ?>utilisateur/emprunts/<?= (int) $emprunt['id'] ?>/annuler"
                                              onsubmit="return confirm('Annuler cette demande d\\'emprunt ?');">
                                            <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                                            <button class="btn ghost small" type="submit">Annuler</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php $pagination = $paginationEnCours; require __DIR__ . '/../_partials/pagination.php'; ?>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Historique</h2>

    <?php if ($historique === []): ?>
        <p class="empty-state">Aucun historique disponible.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Livre</th>
                        <th>Statut</th>
                        <th>Retour effectif</th>
                        <th>Pénalité</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historique as $emprunt): ?>
                        <tr>
                            <td>
                                <ul class="loan-books">
                                    <?php foreach ($emprunt['livres'] as $livreEmprunte): ?>
                                        <li>
                                            <a href="<?= escapeView($baseUrl) ?>catalogue/<?= (int) $livreEmprunte['id_livre'] ?>">
                                                <?= escapeView((string) $livreEmprunte['titre']) ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </td>
                            <td><?php renderStatutEmprunt((string) $emprunt['statut']); ?></td>
                            <td><?= escapeView(formatDateFr($emprunt['date_retour_effective'] ?? null)) ?></td>
                            <td><?= escapeView(formatMontant((float) ($emprunt['penalite'] ?? 0))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php $pagination = $paginationHistorique; require __DIR__ . '/../_partials/pagination.php'; ?>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../espace/_footer.php'; ?>

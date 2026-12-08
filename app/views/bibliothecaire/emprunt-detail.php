<?php require __DIR__ . '/../espace/_header.php'; ?>

<div class="page-head">
    <div>
        <h1>Fiche de l’emprunt #<?= (int) $emprunt['id'] ?></h1>
        <p class="sub"><?= count($emprunt['livres']) ?> livre(s) dans cette demande</p>
    </div>
    <a class="btn ghost" href="<?= escapeView($baseUrl) ?>bibliothecaire/emprunts">← Retour aux emprunts</a>
</div>

<?php renderFlashMessages($flashMessages); ?>

<?php if ($aNouvellesProlongations): ?>
    <div class="alert alert-success" role="status">
        Une nouvelle prolongation a été enregistrée pour cet emprunt.
    </div>
<?php endif; ?>

<section class="panel">
    <h2>Informations de l’emprunt</h2>
    <dl class="definition-list">
        <dt>Membre</dt>
        <dd>
            <a href="<?= escapeView($baseUrl) ?>bibliothecaire/membres/<?= (int) $emprunt['id_utilisateur'] ?>">
                <?= escapeView((string) $emprunt['utilisateur_nom']) ?>
            </a>
            <span class="muted"><?= escapeView((string) $emprunt['utilisateur_email']) ?></span>
        </dd>
        <dt>Statut</dt>
        <dd><?php renderStatutEmprunt((string) $emprunt['statut']); ?></dd>
        <dt>Date de la demande</dt>
        <dd><?= escapeView(formatDateFr($emprunt['date_emp'] ?? null)) ?></dd>
        <dt>Date de retour prévue</dt>
        <dd><?= escapeView(formatDateFr($emprunt['date_retour_prevue'] ?? null)) ?></dd>
        <dt>Prolongations</dt>
        <dd>
            <?= (int) $emprunt['nombre_renouvellements'] ?> fois
            <?php if (!empty($emprunt['date_retour_effective'])): ?>
                · rendu le <?= escapeView(formatDateFr($emprunt['date_retour_effective'])) ?>
            <?php endif; ?>
        </dd>
    </dl>

    <?php if ($emprunt['statut'] === 'en_attente'): ?>
        <div class="actions-row">
            <form method="post" action="<?= escapeView($baseUrl) ?>bibliothecaire/emprunts/<?= (int) $emprunt['id'] ?>/valider">
                <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                <button class="btn" type="submit">Valider la demande</button>
            </form>
            <form method="post" action="<?= escapeView($baseUrl) ?>bibliothecaire/emprunts/<?= (int) $emprunt['id'] ?>/annuler"
                  onsubmit="return confirm('Annuler cette demande ?');">
                <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                <button class="btn ghost" type="submit">Annuler la demande</button>
            </form>
        </div>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Livres empruntés</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Livre</th>
                    <th>Exemplaire</th>
                    <th>État / statut</th>
                    <th>Retour</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($emprunt['livres'] as $livreEmprunte): ?>
                    <tr>
                        <td>
                            <a href="<?= escapeView($baseUrl) ?>catalogue/<?= (int) $livreEmprunte['id_livre'] ?>">
                                <?= escapeView((string) $livreEmprunte['titre']) ?>
                            </a>
                            <span class="muted"><?= escapeView(trim((string) $livreEmprunte['auteur_prenom'] . ' ' . (string) $livreEmprunte['auteur_nom'])) ?></span>
                        </td>
                        <td><?= escapeView((string) ($livreEmprunte['code_inventaire'] ?? '—')) ?></td>
                        <td>
                            <?php renderStatutEmprunt((string) $livreEmprunte['statut_livre']); ?>
                            <?php if (!empty($livreEmprunte['etat_retour'])): ?>
                                <span class="muted"><?= escapeView(getLibelleEtatExemplaire((string) $livreEmprunte['etat_retour'])) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($livreEmprunte['date_retour_effective'])): ?>
                                <?= escapeView(formatDateFr($livreEmprunte['date_retour_effective'])) ?>
                            <?php else: ?>
                                <?= escapeView(formatDateFr($emprunt['date_retour_prevue'] ?? null)) ?>
                            <?php endif; ?>
                            <?php if ((float) $livreEmprunte['penalite_livre'] > 0): ?>
                                <span class="muted">Pénalité : <?= escapeView(formatMontant((float) $livreEmprunte['penalite_livre'])) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($emprunt['statut'] === 'en_cours' && $livreEmprunte['statut_livre'] === 'en_cours'): ?>
                                <form method="post"
                                      action="<?= escapeView($baseUrl) ?>bibliothecaire/emprunts/<?= (int) $emprunt['id'] ?>/livres/<?= (int) $livreEmprunte['id_emprunt_livre'] ?>/retour"
                                      class="inline-form">
                                    <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                                    <select name="etatExemplaire" required>
                                        <?php foreach ($etatsExemplaire as $etat): ?>
                                            <option value="<?= escapeView($etat) ?>" <?= ($livreEmprunte['exemplaire_etat'] ?? '') === $etat ? 'selected' : '' ?>>
                                                <?= escapeView(getLibelleEtatExemplaire($etat)) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn small" type="submit">Confirmer le rendu</button>
                                </form>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <h2>Historique des prolongations</h2>
    <?php if ($prolongations === []): ?>
        <?php if ((int) $emprunt['nombre_renouvellements'] > 0): ?>
            <p class="notice">
                <?= (int) $emprunt['nombre_renouvellements'] ?> prolongation(s) antérieure(s). Leur historique détaillé n’est pas disponible.
            </p>
        <?php else: ?>
            <p class="empty-state">Cet emprunt n’a pas été prolongé.</p>
        <?php endif; ?>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Prolongation</th>
                        <th>Nouvelle échéance</th>
                        <th>Date de la demande</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($prolongations as $prolongation): ?>
                        <tr>
                            <td>
                                <?= (int) $prolongation['nombre_renouvellement'] ?>
                                (<?= escapeView(formatDateFr($prolongation['ancienne_date_retour_prevue'])) ?>
                                → <?= escapeView(formatDateFr($prolongation['nouvelle_date_retour_prevue'])) ?>)
                            </td>
                            <td><?= escapeView(formatDateFr($prolongation['nouvelle_date_retour_prevue'])) ?></td>
                            <td><?= escapeView(formatDateFr($prolongation['date_prolongation'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../espace/_footer.php'; ?>

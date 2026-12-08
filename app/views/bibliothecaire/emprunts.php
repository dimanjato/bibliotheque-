<?php require __DIR__ . '/../espace/_header.php'; ?>

<div class="page-head">
    <div>
        <h1>Gestion des emprunts</h1>
        <p class="sub">Validez les demandes, enregistrez les retours et suivez les retards. Durée standard : <?= (int) $dureeEmpruntJours ?> jours.</p>
    </div>
    <a class="btn secondary" href="<?= escapeView($baseUrl) ?>bibliothecaire/emprunts?statut=en_attente">Demandes à valider</a>
</div>

<?php renderFlashMessages($flashMessages); ?>

<section class="panel">
    <form method="get" action="<?= escapeView($baseUrl) ?>bibliothecaire/emprunts" class="filters">
        <input type="hidden" name="perPage" value="<?= (int) $pagination['perPage'] ?>">
        <div>
            <label for="recherche">Recherche</label>
            <input id="recherche" type="search" name="recherche" value="<?= escapeView($recherche) ?>"
                   placeholder="Membre ou livre">
        </div>
        <div>
            <label for="statut">Statut</label>
            <select id="statut" name="statut">
                <option value="">Tous</option>
                <option value="en_attente" <?= $statut === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                <option value="en_cours" <?= $statut === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                <option value="rendu" <?= $statut === 'rendu' ? 'selected' : '' ?>>Rendu</option>
                <option value="annule" <?= $statut === 'annule' ? 'selected' : '' ?>>Annulé</option>
            </select>
        </div>
        <label class="checkbox">
            <input type="checkbox" name="retard" value="1" <?= $retard ? 'checked' : '' ?>>
            Retards uniquement
        </label>
        <button class="btn secondary" type="submit">Filtrer</button>
        <a class="btn ghost" href="<?= escapeView($baseUrl) ?>bibliothecaire/emprunts">Réinitialiser</a>
    </form>
</section>

<section class="panel">
    <?php if ($emprunts === []): ?>
        <p class="empty-state">Aucun emprunt ne correspond aux critères.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Membre</th>
                        <th>Livre</th>
                        <th>Exemplaire</th>
                        <th>Dates</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($emprunts as $emprunt): ?>
                        <?php
                        $estEnRetard = $emprunt['statut'] === 'en_cours'
                            && !empty($emprunt['date_retour_prevue'])
                            && substr((string) $emprunt['date_retour_prevue'], 0, 10) < date('Y-m-d');
                        ?>
                        <tr>
                            <td>
                                <a href="<?= escapeView($baseUrl) ?>bibliothecaire/membres/<?= (int) $emprunt['id_utilisateur'] ?>">
                                    <?= escapeView((string) $emprunt['utilisateur_nom']) ?>
                                </a>
                                <span class="muted"><?= escapeView((string) $emprunt['utilisateur_email']) ?></span>
                            </td>
                            <td><?= escapeView((string) $emprunt['titre']) ?></td>
                            <td><?= escapeView((string) ($emprunt['code_inventaire'] ?? '—')) ?></td>
                            <td>
                                <span class="muted">Emprunt : <?= escapeView(formatDateFr($emprunt['date_emp'] ?? null)) ?></span><br>
                                Retour : <?= escapeView(formatDateFr($emprunt['date_retour_prevue'] ?? null)) ?>
                            </td>
                            <td>
                                <?php renderStatutEmprunt((string) $emprunt['statut']); ?>
                                <?php if ($estEnRetard): ?>
                                    <span class="pill red">En retard</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="actions-row">
                                    <?php if ($emprunt['statut'] === 'en_attente'): ?>
                                        <form method="post" action="<?= escapeView($baseUrl) ?>bibliothecaire/emprunts/<?= (int) $emprunt['id'] ?>/valider">
                                            <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                                            <button class="btn small" type="submit">Valider</button>
                                        </form>
                                        <form method="post" action="<?= escapeView($baseUrl) ?>bibliothecaire/emprunts/<?= (int) $emprunt['id'] ?>/annuler"
                                              onsubmit="return confirm('Annuler cette demande ?');">
                                            <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                                            <button class="btn ghost small" type="submit">Annuler</button>
                                        </form>
                                    <?php elseif ($emprunt['statut'] === 'en_cours'): ?>
                                        <form method="post" action="<?= escapeView($baseUrl) ?>bibliothecaire/emprunts/<?= (int) $emprunt['id'] ?>/retour" class="inline-form">
                                            <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                                            <select name="etatExemplaire" required>
                                                <?php foreach ($etatsExemplaire as $etat): ?>
                                                    <option value="<?= escapeView($etat) ?>" <?= ($emprunt['exemplaire_etat'] ?? '') === $etat ? 'selected' : '' ?>>
                                                        <?= escapeView(getLibelleEtatExemplaire($etat)) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="btn small" type="submit">Retour</button>
                                        </form>
                                        <form method="post" action="<?= escapeView($baseUrl) ?>bibliothecaire/emprunts/<?= (int) $emprunt['id'] ?>/annuler"
                                              onsubmit="return confirm('Annuler cet emprunt ?');">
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
        <?php require __DIR__ . '/../_partials/pagination.php'; ?>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../espace/_footer.php'; ?>

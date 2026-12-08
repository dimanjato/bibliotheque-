<?php require __DIR__ . '/../espace/_header.php'; ?>

<div class="page-head">
    <div>
        <h1><?= escapeView((string) $membre['nom']) ?></h1>
        <p class="sub"><?= escapeView((string) $membre['email']) ?></p>
    </div>
    <a class="btn ghost" href="<?= escapeView($baseUrl) ?>bibliothecaire/membres">← Retour aux membres</a>
</div>

<?php renderFlashMessages($flashMessages); ?>

<div class="two-columns">
    <section class="panel">
        <div class="panel-head">
            <h2>Informations</h2>
            <?php renderStatutCompte((string) $membre['statut']); ?>
        </div>

        <dl class="definition-list">
            <dt>Nom</dt>
            <dd><?= escapeView((string) $membre['nom']) ?></dd>
            <dt>Email</dt>
            <dd><?= escapeView((string) $membre['email']) ?></dd>
            <dt>Téléphone</dt>
            <dd><?= escapeView((string) ($membre['telephone'] ?? '—')) ?></dd>
            <dt>Adresse</dt>
            <dd><?= escapeView((string) ($membre['adresse'] ?? '—')) ?></dd>
            <dt>Inscription</dt>
            <dd><?= escapeView(formatDateFr($membre['date_inscription'] ?? null)) ?></dd>
            <?php if (!empty($membre['motif_blocage'])): ?>
                <dt>Motif du blocage</dt>
                <dd><?= escapeView((string) $membre['motif_blocage']) ?></dd>
            <?php endif; ?>
            <dt>Pénalités cumulées</dt>
            <dd><?= escapeView(formatMontant((float) $totalPenalites)) ?></dd>
        </dl>
    </section>

    <section class="panel">
        <h2>Actions</h2>

        <?php if ($membre['statut'] === 'en_attente'): ?>
            <form method="post" action="<?= escapeView($baseUrl) ?>bibliothecaire/membres/<?= (int) $membre['id'] ?>/valider">
                <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                <button class="btn" type="submit">Valider l'inscription</button>
            </form>
        <?php elseif ($membre['statut'] === 'bloque'): ?>
            <form method="post" action="<?= escapeView($baseUrl) ?>bibliothecaire/membres/<?= (int) $membre['id'] ?>/debloquer">
                <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                <button class="btn" type="submit">Débloquer le compte</button>
            </form>
        <?php else: ?>
            <form method="post" action="<?= escapeView($baseUrl) ?>bibliothecaire/membres/<?= (int) $membre['id'] ?>/bloquer" class="form">
                <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                <label for="motifBlocage">Motif du blocage</label>
                <textarea id="motifBlocage" name="motifBlocage" rows="3" required></textarea>
                <button class="btn danger" type="submit">Bloquer le compte</button>
            </form>
        <?php endif; ?>
    </section>
</div>

<section class="panel">
    <h2>Emprunts</h2>

    <?php if ($emprunts === []): ?>
        <p class="empty-state">Aucun emprunt pour ce membre.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Livre</th>
                        <th>Statut</th>
                        <th>Emprunt</th>
                        <th>Retour prévu</th>
                        <th>Pénalité</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($emprunts as $emprunt): ?>
                        <tr>
                            <td>
                                <ul class="loan-books">
                                    <?php foreach ($emprunt['livres'] as $livreEmprunte): ?>
                                        <li><?= escapeView((string) $livreEmprunte['titre']) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </td>
                            <td><?php renderStatutEmprunt((string) $emprunt['statut']); ?></td>
                            <td><?= escapeView(formatDateFr($emprunt['date_emp'] ?? null)) ?></td>
                            <td><?= escapeView(formatDateFr($emprunt['date_retour_prevue'] ?? null)) ?></td>
                            <td><?= escapeView(formatMontant((float) ($emprunt['penalite'] ?? 0))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php $pagination = $paginationEmprunts; require __DIR__ . '/../_partials/pagination.php'; ?>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Pénalités</h2>

    <?php if ($penalites === []): ?>
        <p class="empty-state">Aucune pénalité enregistrée.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Livre</th>
                        <th>Retour effectif</th>
                        <th>Pénalité</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($penalites as $penalite): ?>
                        <tr>
                            <td><?= escapeView((string) $penalite['titre']) ?></td>
                            <td><?= escapeView(formatDateFr($penalite['date_retour_effective'] ?? null)) ?></td>
                            <td><?= escapeView(formatMontant((float) ($penalite['penalite'] ?? 0))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php $pagination = $paginationPenalites; require __DIR__ . '/../_partials/pagination.php'; ?>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../espace/_footer.php'; ?>

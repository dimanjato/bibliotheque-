<?php require __DIR__ . '/../espace/_header.php'; ?>

<div class="page-head">
    <div>
        <h1>Bonjour, <?= escapeView($nomUtilisateur) ?></h1>
        <p class="sub">Votre tableau de bord membre.</p>
    </div>
    <a class="btn" href="<?= escapeView($baseUrl) ?>catalogue">Explorer le catalogue</a>
</div>

<?php renderFlashMessages($flashMessages); ?>

<?php if ($statutUtilisateur !== 'actif'): ?>
    <div class="alert alert-error">
        Votre compte est <?= escapeView($statutUtilisateur === 'bloque' ? 'bloqué' : 'en attente de validation') ?>.
        <?php if ($statutUtilisateur === 'bloque'): ?>
            Contactez un bibliothécaire pour plus d'informations.
        <?php else: ?>
            Vous pourrez emprunter dès qu'un bibliothécaire aura validé votre inscription.
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="stats-grid">
    <article class="stat-card">
        <span class="stat-value"><?= (int) $nombreEmpruntsEnCours ?></span>
        <span class="stat-label">Emprunts en cours</span>
    </article>
    <article class="stat-card">
        <span class="stat-value"><?= (int) $nombreFavoris ?></span>
        <span class="stat-label">Livres favoris</span>
    </article>
    <article class="stat-card">
        <span class="stat-value"><?= escapeView(formatMontant((float) $totalPenalites)) ?></span>
        <span class="stat-label">Pénalités cumulées</span>
    </article>
</div>

<section class="panel">
    <div class="panel-head">
        <h2>Emprunts en cours</h2>
        <a class="btn ghost small" href="<?= escapeView($baseUrl) ?>utilisateur/emprunts">Tout voir</a>
    </div>

    <?php if ($empruntsEnCours === []): ?>
        <p class="empty-state">Aucun emprunt en cours. Choisissez un livre dans le catalogue.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Livre</th>
                        <th>Statut</th>
                        <th>Retour prévu</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($empruntsEnCours as $emprunt): ?>
                        <tr>
                            <td>
                                <a href="<?= escapeView($baseUrl) ?>catalogue/<?= (int) $emprunt['id_livre'] ?>">
                                    <?= escapeView((string) $emprunt['titre']) ?>
                                </a>
                                <span class="muted"><?= escapeView(getAuteurNomComplet($emprunt)) ?></span>
                            </td>
                            <td><?php renderStatutEmprunt((string) $emprunt['statut']); ?></td>
                            <td><?= escapeView(formatDateFr($emprunt['date_retour_prevue'] ?? null)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php $pagination = $paginationEnCours; require __DIR__ . '/../_partials/pagination.php'; ?>
    <?php endif; ?>
</section>

<section class="panel">
    <div class="panel-head">
        <h2>Derniers retours</h2>
        <a class="btn ghost small" href="<?= escapeView($baseUrl) ?>utilisateur/emprunts">Historique</a>
    </div>

    <?php if ($historique === []): ?>
        <p class="empty-state">Aucun emprunt terminé pour le moment.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Livre</th>
                        <th>Statut</th>
                        <th>Retour</th>
                        <th>Pénalité</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historique as $emprunt): ?>
                        <tr>
                            <td><?= escapeView((string) $emprunt['titre']) ?></td>
                            <td><?php renderStatutEmprunt((string) $emprunt['statut']); ?></td>
                            <td><?= escapeView(formatDateFr($emprunt['date_retour_effective'] ?? null)) ?></td>
                            <td><?= escapeView(formatMontant((float) ($emprunt['penalite'] ?? 0))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../espace/_footer.php'; ?>

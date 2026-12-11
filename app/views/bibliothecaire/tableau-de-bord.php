<?php require __DIR__ . '/../espace/_header.php'; ?>

<div class="page-head">
    <div>
        <h1>Tableau de bord</h1>
        <p class="sub">Vue d'ensemble du fonds documentaire et des emprunts.</p>
    </div>
    <a class="btn" href="<?= escapeView($baseUrl) ?>bibliothecaire/livres/nouveau">＋ Ajouter un livre</a>
</div>

<?php renderFlashMessages($flashMessages); ?>

<?php if ($nombreLivresStockBas > 0): ?>
    <div class="alert alert-error" role="alert">
        <strong>⚠ Stock bas :</strong>
        <?= (int) $nombreLivresStockBas ?> livre(s) ont atteint le seuil de stock bas
        (<?= (int) $seuilStockBas ?> exemplaire(s) disponible(s) ou moins).
        <a href="<?= escapeView($baseUrl) ?>bibliothecaire/livres?stock_bas=1">Voir les livres concernés</a>
    </div>
<?php endif; ?>

<?php if ($empruntsEnRetard > 0): ?>
    <div class="alert alert-error" role="alert">
        <strong>⏰ Emprunts en retard :</strong>
        <?= (int) $empruntsEnRetard ?> emprunt(s) ont dépassé leur date de retour prévue.
        <a href="<?= escapeView($baseUrl) ?>bibliothecaire/emprunts?retard=1">Voir les emprunts en retard</a>
    </div>
<?php endif; ?>

<?php if ($prolongationsNonLues > 0): ?>
    <div class="alert alert-success" role="status">
        <?= (int) $prolongationsNonLues ?> prolongation(s) effectuée(s) nécessitent votre attention.
        <a href="<?= escapeView($baseUrl) ?>bibliothecaire/emprunts">Consulter les emprunts</a>
    </div>
<?php endif; ?>

<div class="stats-grid">
    <article class="stat-card">
        <span class="stat-value"><?= (int) $nombreLivres ?></span>
        <span class="stat-label">Livres au catalogue</span>
    </article>
    <article class="stat-card">
        <span class="stat-value"><?= (int) $nombreExemplaires ?></span>
        <span class="stat-label">Exemplaires physiques</span>
    </article>
    <article class="stat-card">
        <span class="stat-value"><?= (int) $nombreExemplairesDisponibles ?></span>
        <span class="stat-label">Exemplaires disponibles</span>
    </article>
    <article class="stat-card">
        <span class="stat-value"><?= (int) $empruntsEnAttente ?></span>
        <span class="stat-label">Demandes à valider</span>
    </article>
    <article class="stat-card">
        <span class="stat-value"><?= (int) $empruntsEnCours ?></span>
        <span class="stat-label">Emprunts en cours</span>
    </article>
    <article class="stat-card warning">
        <span class="stat-value"><?= (int) $empruntsEnRetard ?></span>
        <span class="stat-label">Emprunts en retard</span>
    </article>
    <article class="stat-card warning">
        <span class="stat-value"><?= (int) $membresEnAttente ?></span>
        <span class="stat-label">Membres à valider</span>
    </article>
</div>

<section class="panel">
    <div class="panel-head">
        <h2>Dernières demandes et emprunts</h2>
        <a class="btn ghost small" href="<?= escapeView($baseUrl) ?>bibliothecaire/emprunts">Tout voir</a>
    </div>

    <?php if ($derniersEmprunts === []): ?>
        <p class="empty-state">Aucun emprunt enregistré.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Membre</th>
                        <th>Livres</th>
                        <th>Statut</th>
                        <th>Échéance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($derniersEmprunts as $emprunt): ?>
                        <tr>
                            <td>
                                <a href="<?= escapeView($baseUrl) ?>bibliothecaire/emprunts/<?= (int) $emprunt['id'] ?>">
                                    <?= escapeView((string) $emprunt['utilisateur_nom']) ?>
                                </a>
                            </td>
                            <td>
                                <a href="<?= escapeView($baseUrl) ?>bibliothecaire/emprunts/<?= (int) $emprunt['id'] ?>">
                                    <?= count($emprunt['livres']) ?> livre(s) emprunté(s)
                                </a>
                                <?php if ((int) $emprunt['prolongations_non_lues'] > 0): ?>
                                    <span class="pill orange"><?= (int) $emprunt['prolongations_non_lues'] ?> prolongation(s) à voir</span>
                                <?php endif; ?>
                            </td>
                            <td><?php renderStatutEmprunt((string) $emprunt['statut']); ?></td>
                            <td><?= escapeView(formatDateFr($emprunt['date_retour_prevue'] ?? null)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Actions rapides</h2>
    <div class="actions-row">
        <a class="btn secondary" href="<?= escapeView($baseUrl) ?>bibliothecaire/emprunts?statut=en_attente">Valider les demandes</a>
        <a class="btn secondary" href="<?= escapeView($baseUrl) ?>bibliothecaire/emprunts?retard=1">Voir les retards</a>
        <a class="btn secondary" href="<?= escapeView($baseUrl) ?>bibliothecaire/membres?statut=en_attente">Valider les inscriptions</a>
        <a class="btn secondary" href="<?= escapeView($baseUrl) ?>bibliothecaire/livres/corbeille">Ouvrir la corbeille</a>
    </div>
</section>

<?php require __DIR__ . '/../espace/_footer.php'; ?>

<?php require __DIR__ . '/../espace/_header.php'; ?>

<div class="page-head">
    <div>
        <h1>Administration</h1>
        <p class="sub">Comptes, règles de prêt, catalogue et indicateurs de la bibliothèque.</p>
    </div>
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

<div class="stats-grid">
    <article class="stat-card">
        <span class="stat-value"><?= (int) $statistiques['nombreMembres'] ?></span>
        <span class="stat-label">Membres</span>
    </article>
    <article class="stat-card">
        <span class="stat-value"><?= (int) $statistiques['nombreBibliothecaires'] ?></span>
        <span class="stat-label">Bibliothécaires</span>
    </article>
    <article class="stat-card">
        <span class="stat-value"><?= (int) $statistiques['nombreAdministrateurs'] ?></span>
        <span class="stat-label">Administrateurs</span>
    </article>
    <article class="stat-card">
        <span class="stat-value"><?= (int) $statistiques['nombreLivres'] ?></span>
        <span class="stat-label">Livres au catalogue</span>
    </article>
    <article class="stat-card">
        <span class="stat-value"><?= (int) $statistiques['nombreExemplairesDisponibles'] ?> / <?= (int) $statistiques['nombreExemplaires'] ?></span>
        <span class="stat-label">Exemplaires disponibles</span>
    </article>
    <article class="stat-card">
        <span class="stat-value"><?= (int) $statistiques['nombreEmpruntsActifs'] ?></span>
        <span class="stat-label">Emprunts ouverts</span>
    </article>
    <article class="stat-card warning">
        <span class="stat-value"><?= (int) $statistiques['nombreEmpruntsEnRetard'] ?> · <?= number_format((float) $statistiques['tauxRetard'], 1, ',', ' ') ?> %</span>
        <span class="stat-label">Retards · taux sur les emprunts ouverts</span>
    </article>
    <article class="stat-card">
        <span class="stat-value"><?= (int) $statistiques['frequentationMensuelle'] ?></span>
        <span class="stat-label">Lecteurs avec emprunt ce mois</span>
    </article>
</div>

<section class="panel">
    <div class="panel-head">
        <h2>Livres les plus empruntés</h2>
        <a class="btn ghost small" href="<?= escapeView($baseUrl) ?>bibliothecaire/livres">Gérer le catalogue</a>
    </div>

    <?php if ($livresLesPlusEmpruntes === []): ?>
        <p class="empty-state">Aucun emprunt terminé ou en cours à analyser.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Livre</th>
                        <th>Auteur</th>
                        <th>Emprunts</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($livresLesPlusEmpruntes as $livre): ?>
                        <tr>
                            <td><?= escapeView((string) $livre['titre']) ?></td>
                            <td><?= escapeView(trim((string) $livre['auteur_prenom'] . ' ' . (string) $livre['auteur_nom'])) ?></td>
                            <td><?= (int) $livre['nombre_emprunts'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Actions d'administration</h2>
    <div class="actions-row">
        <a class="btn secondary" href="<?= escapeView($baseUrl) ?>admin/comptes">Gérer les comptes staff</a>
        <a class="btn secondary" href="<?= escapeView($baseUrl) ?>admin/regles">Configurer les règles</a>
        <a class="btn secondary" href="<?= escapeView($baseUrl) ?>admin/catalogue">Gérer catégories et emplacements</a>
        <a class="btn secondary" href="<?= escapeView($baseUrl) ?>bibliothecaire/livres">Gérer les livres et exemplaires</a>
        <a class="btn danger" href="<?= escapeView($baseUrl) ?>admin/livres/corbeille">Ouvrir la corbeille définitive</a>
    </div>
</section>

<?php require __DIR__ . '/../espace/_footer.php'; ?>

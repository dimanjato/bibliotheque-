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
        <span class="stat-value"><?= count($empruntsEnCours) ?></span>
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
                        <?php
                        $trierEnCoursUrl = function (string $colonne) use ($baseUrl, $triEnCours, $ordreEnCours, $triHistorique, $ordreHistorique): string {
                            $nouvelOrdre = $triEnCours === $colonne && $ordreEnCours !== 'desc' ? 'desc' : 'asc';
                            $params = ['triEnCours' => $colonne, 'ordreEnCours' => $nouvelOrdre];
                            if ($triHistorique !== '') {
                                $params['triHistorique'] = $triHistorique;
                                $params['ordreHistorique'] = $ordreHistorique;
                            }
                            return $baseUrl . 'utilisateur?' . http_build_query($params);
                        };
                        ?>
                        <th><a href="<?= escapeView($trierEnCoursUrl('livre')) ?>">Livre <?= $triEnCours === 'livre' ? ($ordreEnCours === 'desc' ? '↓' : '↑') : '' ?></a></th>
                        <th><a href="<?= escapeView($trierEnCoursUrl('statut')) ?>">Statut <?= $triEnCours === 'statut' ? ($ordreEnCours === 'desc' ? '↓' : '↑') : '' ?></a></th>
                        <th><a href="<?= escapeView($trierEnCoursUrl('retour')) ?>">Retour prévu <?= $triEnCours === 'retour' ? ($ordreEnCours === 'desc' ? '↓' : '↑') : '' ?></a></th>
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
                        <?php
                        $trierHistoriqueUrl = function (string $colonne) use ($baseUrl, $triHistorique, $ordreHistorique, $triEnCours, $ordreEnCours): string {
                            $nouvelOrdre = $triHistorique === $colonne && $ordreHistorique !== 'desc' ? 'desc' : 'asc';
                            $params = ['triHistorique' => $colonne, 'ordreHistorique' => $nouvelOrdre];
                            if ($triEnCours !== '') {
                                $params['triEnCours'] = $triEnCours;
                                $params['ordreEnCours'] = $ordreEnCours;
                            }
                            return $baseUrl . 'utilisateur?' . http_build_query($params);
                        };
                        ?>
                        <th><a href="<?= escapeView($trierHistoriqueUrl('livre')) ?>">Livre <?= $triHistorique === 'livre' ? ($ordreHistorique === 'desc' ? '↓' : '↑') : '' ?></a></th>
                        <th><a href="<?= escapeView($trierHistoriqueUrl('statut')) ?>">Statut <?= $triHistorique === 'statut' ? ($ordreHistorique === 'desc' ? '↓' : '↑') : '' ?></a></th>
                        <th><a href="<?= escapeView($trierHistoriqueUrl('retour_effectif')) ?>">Retour <?= $triHistorique === 'retour_effectif' ? ($ordreHistorique === 'desc' ? '↓' : '↑') : '' ?></a></th>
                        <th><a href="<?= escapeView($trierHistoriqueUrl('penalite')) ?>">Pénalité <?= $triHistorique === 'penalite' ? ($ordreHistorique === 'desc' ? '↓' : '↑') : '' ?></a></th>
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

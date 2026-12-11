<?php require __DIR__ . '/../espace/_header.php'; ?>

<div class="page-head">
    <div>
        <h1>Corbeille définitive des livres</h1>
        <p class="sub">Cette suppression est irréversible et réservée aux administrateurs.</p>
    </div>
    <a class="btn secondary" href="<?= escapeView($baseUrl) ?>admin">Retour à l’administration</a>
</div>

<?php renderFlashMessages($flashMessages); ?>

<section class="panel">
    <h2>Livres supprimés en attente d’effacement</h2>

    <?php if ($livresSupprimes === []): ?>
        <p class="empty-state">Aucun livre n’attend une suppression définitive.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Titre</th>
                        <th>Auteur</th>
                        <th>Genre</th>
                        <th>Rayon</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($livresSupprimes as $livre): ?>
                        <tr>
                            <td><?= escapeView((string) $livre['titre']) ?></td>
                            <td><?= escapeView(getAuteurNomComplet($livre)) ?></td>
                            <td><?= escapeView((string) $livre['genre_nom']) ?></td>
                            <td><?= escapeView((string) ($livre['rayon'] ?? '—')) ?></td>
                            <td>
                                <form method="post"
                                      action="<?= escapeView($baseUrl) ?>admin/livres/<?= (int) $livre['id'] ?>/supprimer-definitivement"
                                      onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer définitivement ce livre ? Cette action est irréversible.');">
                                    <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                                    <button class="btn danger small" type="submit">Supprimer définitivement</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Journal des suppressions définitives</h2>

    <?php if ($journalSuppressions === []): ?>
        <p class="empty-state">Aucune suppression définitive enregistrée.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Titre supprimé</th>
                        <th>Auteur</th>
                        <th>Administrateur</th>
                        <th>Identifiant original</th>
                        <th>Motif</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($journalSuppressions as $ligne): ?>
                        <tr>
                            <td><?= escapeView(formatDateFr(substr((string) $ligne['date_suppression'], 0, 10))) ?></td>
                            <td><?= escapeView((string) $ligne['titre']) ?></td>
                            <td><?= escapeView((string) ($ligne['auteur'] ?? '—')) ?></td>
                            <td><?= escapeView((string) ($ligne['administrateur_nom'] ?? 'Inconnu')) ?></td>
                            <td><?= (int) $ligne['id_livre_original'] ?></td>
                            <td><?= escapeView((string) ($ligne['raison'] ?? '—')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../espace/_footer.php'; ?>

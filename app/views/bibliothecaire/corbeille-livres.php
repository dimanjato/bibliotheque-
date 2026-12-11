<?php require __DIR__ . '/../espace/_header.php'; ?>

<div class="page-head">
    <div>
        <h1>Corbeille des livres</h1>
        <p class="sub">Livres masqués du catalogue et prêts à être restaurés.</p>
    </div>
    <a class="btn secondary" href="<?= escapeView($baseUrl) ?>bibliothecaire/livres">Retour aux livres</a>
</div>

<?php renderFlashMessages($flashMessages); ?>

<section class="panel">
    <?php if ($livres === []): ?>
        <p class="empty-state">Aucun livre dans la corbeille.</p>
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
                    <?php foreach ($livres as $livre): ?>
                        <tr>
                            <td>
                                <?= escapeView((string) $livre['titre']) ?>
                                <?php if (!empty($livre['annee_pub'])): ?>
                                    <span class="muted"><?= (int) $livre['annee_pub'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?= escapeView(getAuteurNomComplet($livre)) ?></td>
                            <td><?= escapeView((string) $livre['genre_nom']) ?></td>
                            <td><?= escapeView((string) ($livre['rayon'] ?? '—')) ?></td>
                            <td>
                                <form method="post"
                                      action="<?= escapeView($baseUrl) ?>bibliothecaire/livres/<?= (int) $livre['id'] ?>/restaurer"
                                      onsubmit="return confirm('Restaurer ce livre dans le catalogue ?');">
                                    <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                                    <button class="btn small" type="submit">Restaurer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../espace/_footer.php'; ?>

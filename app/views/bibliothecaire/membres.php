<?php require __DIR__ . '/../espace/_header.php'; ?>

<div class="page-head">
    <div>
        <h1>Gestion des membres</h1>
        <p class="sub">Validez les inscriptions, consultez les historiques et gérez les blocages.</p>
    </div>
    <a class="btn ghost" href="<?= escapeView($baseUrl) ?>bibliothecaire/membres?statut=en_attente">Voir les demandes</a>
</div>

<?php renderFlashMessages($flashMessages); ?>

<section class="panel">
    <form method="get" action="<?= escapeView($baseUrl) ?>bibliothecaire/membres" class="filters">
        <input type="hidden" name="perPage" value="<?= (int) $pagination['perPage'] ?>">
        <div>
            <label for="recherche">Recherche</label>
            <input id="recherche" type="search" name="recherche" value="<?= escapeView($recherche) ?>"
                   placeholder="Nom ou email">
        </div>
        <div>
            <label for="statut">Statut</label>
            <select id="statut" name="statut">
                <option value="">Tous</option>
                <option value="actif" <?= $statut === 'actif' ? 'selected' : '' ?>>Actif</option>
                <option value="en_attente" <?= $statut === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                <option value="bloque" <?= $statut === 'bloque' ? 'selected' : '' ?>>Bloqué</option>
            </select>
        </div>
        <button class="btn secondary" type="submit">Filtrer</button>
        <a class="btn ghost" href="<?= escapeView($baseUrl) ?>bibliothecaire/membres">Réinitialiser</a>
    </form>
</section>

<section class="panel">
    <?php if ($membres === []): ?>
        <p class="empty-state">Aucun membre ne correspond aux critères.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Membre</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Inscription</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($membres as $membre): ?>
                        <tr>
                            <td><?= escapeView((string) $membre['nom']) ?></td>
                            <td><?= escapeView((string) $membre['email']) ?></td>
                            <td><?= escapeView((string) ($membre['telephone'] ?? '—')) ?></td>
                            <td><?= escapeView(formatDateFr($membre['date_inscription'] ?? null)) ?></td>
                            <td><?php renderStatutCompte((string) $membre['statut']); ?></td>
                            <td>
                                <a class="btn small" href="<?= escapeView($baseUrl) ?>bibliothecaire/membres/<?= (int) $membre['id'] ?>">Consulter</a>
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

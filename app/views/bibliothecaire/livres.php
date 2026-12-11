<?php require __DIR__ . '/../espace/_header.php'; ?>

<div class="page-head">
    <div>
        <h1>Livres &amp; exemplaires</h1>
        <p class="sub">Recherchez, filtrez et gérez le fonds documentaire.</p>
    </div>
    <div class="actions-row">
        <a class="btn secondary" href="<?= escapeView($baseUrl) ?>bibliothecaire/livres/corbeille">Corbeille</a>
        <a class="btn" href="<?= escapeView($baseUrl) ?>bibliothecaire/livres/nouveau">＋ Ajouter un livre</a>
    </div>
</div>

<?php renderFlashMessages($flashMessages); ?>

<?php if ($filtreStockBas): ?>
    <div class="alert alert-error" role="status">
        <strong>⚠ Stock bas :</strong>
        livres ayant <?= (int) $seuilStockBas ?> exemplaire(s) disponible(s) ou moins.
        <a href="<?= escapeView($baseUrl) ?>bibliothecaire/livres">Afficher tous les livres</a>
    </div>
<?php endif; ?>

<section class="panel">
    <form method="get" action="<?= escapeView($baseUrl) ?>bibliothecaire/livres" class="filters">
        <input type="hidden" name="perPage" value="<?= (int) $pagination['perPage'] ?>">
        <?php if ($filtreStockBas): ?>
            <input type="hidden" name="stock_bas" value="1">
        <?php endif; ?>
        <div>
            <label for="recherche">Recherche</label>
            <input id="recherche" type="search" name="recherche" value="<?= escapeView($recherche) ?>"
                   placeholder="Titre ou auteur">
        </div>
        <div>
            <label for="idGenre">Genre</label>
            <select id="idGenre" name="idGenre">
                <option value="">Tous</option>
                <?php foreach ($genres as $genre): ?>
                    <option value="<?= (int) $genre['id'] ?>" <?= (int) $idGenre === (int) $genre['id'] ? 'selected' : '' ?>>
                        <?= escapeView((string) $genre['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="idAuteur">Auteur</label>
            <select id="idAuteur" name="idAuteur">
                <option value="">Tous</option>
                <?php foreach ($auteurs as $auteur): ?>
                    <option value="<?= (int) $auteur['id'] ?>" <?= (int) $idAuteur === (int) $auteur['id'] ? 'selected' : '' ?>>
                        <?= escapeView(trim((string) $auteur['prenom'] . ' ' . (string) $auteur['nom'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="disponibilite">Disponibilité</label>
            <select id="disponibilite" name="disponibilite">
                <option value="">Toutes</option>
                <option value="disponible" <?= $disponibilite === 'disponible' ? 'selected' : '' ?>>Disponible</option>
                <option value="indisponible" <?= $disponibilite === 'indisponible' ? 'selected' : '' ?>>Indisponible</option>
            </select>
        </div>
        <div>
            <label for="etat">État d'exemplaire</label>
            <select id="etat" name="etat">
                <option value="">Tous</option>
                <?php foreach ($etatsExemplaire as $etat): ?>
                    <option value="<?= escapeView($etat) ?>" <?= $etatExemplaire === $etat ? 'selected' : '' ?>>
                        <?= escapeView(getLibelleEtatExemplaire($etat)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn secondary" type="submit">Filtrer</button>
        <a class="btn ghost" href="<?= escapeView($baseUrl) ?>bibliothecaire/livres">Réinitialiser</a>
    </form>
</section>

<section class="panel">
    <?php if ($livres === []): ?>
        <p class="empty-state">Aucun livre ne correspond aux critères.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Livre</th>
                        <th>Auteur</th>
                        <th>Genre</th>
                        <th>Rayon</th>
                        <th>Exemplaires</th>
                        <th>Disponibles</th>
                        <th>Actions</th>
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
                            <td><?= (int) $livre['nombre_exemplaires'] ?></td>
                            <td>
                                <?php
                                $statutDisponibilite = $livre['statut_disponibilite'];
                                $libelleDisponibilite = [
                                    'disponible' => 'Disponible',
                                    'reserve' => 'Réservé',
                                    'emprunte' => 'Emprunté',
                                    'indisponible' => 'Indisponible',
                                ][$statutDisponibilite] ?? 'Indisponible';
                                $couleurDisponibilite = $statutDisponibilite === 'disponible'
                                    ? 'green'
                                    : ($statutDisponibilite === 'indisponible' ? 'gray' : 'orange');
                                ?>
                                <span class="pill <?= escapeView($couleurDisponibilite) ?>">
                                    <?= escapeView($libelleDisponibilite) ?>
                                    (<?= (int) $livre['nombre_exemplaires_disponibles'] ?> disponible(s))
                                </span>
                                <?php if ((int) $livre['nombre_exemplaires_disponibles'] <= (int) $seuilStockBas): ?>
                                    <span class="pill red">Stock bas</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a class="btn small" href="<?= escapeView($baseUrl) ?>bibliothecaire/livres/<?= (int) $livre['id'] ?>/modifier">Modifier</a>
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

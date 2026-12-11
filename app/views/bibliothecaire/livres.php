<?php require __DIR__ . '/../espace/_header.php'; ?>

<div class="page-head">
    <div>
        <h1>Livres &amp; exemplaires</h1>
        <p class="sub">Recherchez, filtrez et gérez le fonds documentaire.</p>
    </div>
    <a class="btn" href="<?= escapeView($baseUrl) ?>bibliothecaire/livres/nouveau">＋ Ajouter un livre</a>
</div>

<?php renderFlashMessages($flashMessages); ?>

<section class="panel">
    <form method="get" action="<?= escapeView($baseUrl) ?>bibliothecaire/livres" class="filters">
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
                        <?php
                        $paramsTriCommuns = [
                            'recherche' => $recherche,
                            'idGenre' => $idGenre,
                            'idAuteur' => $idAuteur,
                            'disponibilite' => $disponibilite,
                            'etat' => $etatExemplaire,
                        ];
                        $trierLivreUrl = function (string $colonne) use ($baseUrl, $paramsTriCommuns, $tri, $ordre): string {
                            $nouvelOrdre = $tri === $colonne && $ordre !== 'desc' ? 'desc' : 'asc';
                            $params = array_filter($paramsTriCommuns, static fn($valeur) => $valeur !== '' && $valeur !== null);
                            $params['tri'] = $colonne;
                            $params['ordre'] = $nouvelOrdre;
                            return $baseUrl . 'bibliothecaire/livres?' . http_build_query($params);
                        };
                        ?>
                        <th><a href="<?= escapeView($trierLivreUrl('titre')) ?>">Livre <?= $tri === 'titre' ? ($ordre === 'desc' ? '↓' : '↑') : '' ?></a></th>
                        <th><a href="<?= escapeView($trierLivreUrl('auteur')) ?>">Auteur <?= $tri === 'auteur' ? ($ordre === 'desc' ? '↓' : '↑') : '' ?></a></th>
                        <th><a href="<?= escapeView($trierLivreUrl('genre')) ?>">Genre <?= $tri === 'genre' ? ($ordre === 'desc' ? '↓' : '↑') : '' ?></a></th>
                        <th><a href="<?= escapeView($trierLivreUrl('rayon')) ?>">Rayon <?= $tri === 'rayon' ? ($ordre === 'desc' ? '↓' : '↑') : '' ?></a></th>
                        <th><a href="<?= escapeView($trierLivreUrl('exemplaires')) ?>">Exemplaires <?= $tri === 'exemplaires' ? ($ordre === 'desc' ? '↓' : '↑') : '' ?></a></th>
                        <th><a href="<?= escapeView($trierLivreUrl('disponibles')) ?>">Disponibles <?= $tri === 'disponibles' ? ($ordre === 'desc' ? '↓' : '↑') : '' ?></a></th>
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
                                <span class="pill <?= (int) $livre['nombre_exemplaires_disponibles'] > 0 ? 'green' : 'orange' ?>">
                                    <?= (int) $livre['nombre_exemplaires_disponibles'] ?>
                                </span>
                            </td>
                            <td>
                                <a class="btn small" href="<?= escapeView($baseUrl) ?>bibliothecaire/livres/<?= (int) $livre['id'] ?>/modifier">Modifier</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../espace/_footer.php'; ?>

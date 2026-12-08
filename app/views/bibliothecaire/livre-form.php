<?php require __DIR__ . '/../espace/_header.php'; ?>
<?php
$estModification = $livre !== null;
$valeurTitre = $anciennesValeurs['titre'] ?? (string) ($livre['titre'] ?? '');
$valeurIdAuteur = (int) ($anciennesValeurs['idAuteur'] ?? ($livre['id_auteur'] ?? 0));
$valeurAnnee = $anciennesValeurs['anneePublication'] ?? (string) ($livre['annee_pub'] ?? '');
$valeurIdGenre = (int) ($anciennesValeurs['idGenre'] ?? ($livre['id_genre'] ?? 0));
$valeurIdEditeur = (int) ($anciennesValeurs['idEditeur'] ?? ($livre['id_editeur'] ?? 0));
$valeurResume = $anciennesValeurs['resume'] ?? (string) ($livre['resume'] ?? '');
$valeurRayon = $anciennesValeurs['rayon'] ?? (string) ($livre['rayon'] ?? '');
$contexteLivre = $estModification ? '?idLivre=' . (int) $livre['id'] : '';
$actionFormulaire = $estModification
    ? $baseUrl . 'bibliothecaire/livres/' . (int) $livre['id']
    : $baseUrl . 'bibliothecaire/livres';
?>

<div class="page-head">
    <div>
        <h1><?= $estModification ? 'Modifier un livre' : 'Ajouter un livre' ?></h1>
        <p class="sub"><?= $estModification ? 'Mettez à jour la fiche et gérez les exemplaires.' : 'Créez la fiche bibliographique, puis ajoutez les exemplaires physiques.' ?></p>
    </div>
    <a class="btn ghost" href="<?= escapeView($baseUrl) ?>bibliothecaire/livres">← Retour à la liste</a>
</div>

<?php renderFlashMessages($flashMessages); ?>

<section class="panel">
    <form method="post" enctype="multipart/form-data" action="<?= escapeView($actionFormulaire) ?>" class="form">
        <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">

        <label for="titre">Titre</label>
        <input id="titre" type="text" name="titre" required value="<?= escapeView($valeurTitre) ?>">
        <?php if (isset($erreurs['titre'])): ?><p class="field-error"><?= escapeView($erreurs['titre']) ?></p><?php endif; ?>

        <div class="form-row">
            <div>
                <label for="idAuteur">Auteur</label>
                <select id="idAuteur" name="idAuteur" required>
                    <option value="">Sélectionner</option>
                    <?php foreach ($auteurs as $auteur): ?>
                        <option value="<?= (int) $auteur['id'] ?>" <?= $valeurIdAuteur === (int) $auteur['id'] ? 'selected' : '' ?>>
                            <?= escapeView(trim((string) $auteur['prenom'] . ' ' . (string) $auteur['nom'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($erreurs['idAuteur'])): ?><p class="field-error"><?= escapeView($erreurs['idAuteur']) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="idGenre">Genre</label>
                <select id="idGenre" name="idGenre" required>
                    <option value="">Sélectionner</option>
                    <?php foreach ($genres as $genre): ?>
                        <option value="<?= (int) $genre['id'] ?>" <?= $valeurIdGenre === (int) $genre['id'] ? 'selected' : '' ?>>
                            <?= escapeView((string) $genre['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($erreurs['idGenre'])): ?><p class="field-error"><?= escapeView($erreurs['idGenre']) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="form-row">
            <div>
                <label for="anneePublication">Année de publication</label>
                <input id="anneePublication" type="number" name="anneePublication" value="<?= escapeView($valeurAnnee) ?>">
                <?php if (isset($erreurs['anneePublication'])): ?><p class="field-error"><?= escapeView($erreurs['anneePublication']) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="idEditeur">Éditeur</label>
                <select id="idEditeur" name="idEditeur">
                    <option value="">Non renseigné</option>
                    <?php foreach ($editeurs as $editeur): ?>
                        <option value="<?= (int) $editeur['id'] ?>" <?= $valeurIdEditeur === (int) $editeur['id'] ? 'selected' : '' ?>>
                            <?= escapeView((string) $editeur['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div>
                <label for="rayon">Rayon</label>
                <input id="rayon" type="text" name="rayon" value="<?= escapeView($valeurRayon) ?>" placeholder="Ex. R1-3">
            </div>
            <div>
                <label for="couverture">Fichier de couverture</label>
                <input id="couverture" type="file" name="couverture" accept="image/jpeg,image/png,image/webp,image/gif">
                <small>JPG, PNG, WebP ou GIF, 5 Mo maximum.</small>
                <?php if (isset($erreurs['couverture'])): ?><p class="field-error"><?= escapeView($erreurs['couverture']) ?></p><?php endif; ?>
                <?php if ($estModification && !empty($livre['couverture'])): ?>
                    <p>Couverture actuelle :</p>
                    <img src="<?= escapeView($baseUrl) ?>couverture/<?= (int) $livre['id'] ?>" alt="Couverture actuelle de <?= escapeView($valeurTitre) ?>" width="120">
                <?php endif; ?>
            </div>
        </div>

        <label for="resume">Résumé</label>
        <textarea id="resume" name="resume" rows="5"><?= escapeView($valeurResume) ?></textarea>

        <button class="btn" type="submit"><?= $estModification ? 'Enregistrer les modifications' : 'Créer le livre' ?></button>
    </form>

    <?php if ($roleUtilisateur === 'Bibliothecaire'): ?>
        <div class="form-row">
            <a class="btn secondary" href="<?= escapeView($baseUrl) ?>bibliothecaire/auteurs/nouveau<?= escapeView($contexteLivre) ?>">Ajouter un auteur</a>
            <a class="btn secondary" href="<?= escapeView($baseUrl) ?>bibliothecaire/editeurs/nouveau<?= escapeView($contexteLivre) ?>">Ajouter un éditeur</a>
        </div>
    <?php endif; ?>

    <?php if ($estModification): ?>
        <form method="post" action="<?= escapeView($baseUrl) ?>bibliothecaire/livres/<?= (int) $livre['id'] ?>/supprimer"
              class="danger-zone"
              onsubmit="return confirm('Supprimer définitivement ce livre ?');">
            <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
            <button class="btn danger" type="submit">Supprimer ce livre</button>
        </form>
    <?php endif; ?>
</section>

<?php if ($estModification): ?>
    <section class="panel">
        <div class="panel-head">
            <h2>Exemplaires physiques</h2>
            <span class="muted"><?= (int) $paginationExemplaires['totalItems'] ?> exemplaire(s)</span>
        </div>

        <form method="post" action="<?= escapeView($baseUrl) ?>bibliothecaire/livres/<?= (int) $livre['id'] ?>/exemplaires" class="filters">
            <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
            <div>
                <label for="codeInventaire">Code d'inventaire</label>
                <input id="codeInventaire" type="text" name="codeInventaire" required placeholder="Ex. INV-2026-001">
            </div>
            <div>
                <label for="etat">État</label>
                <select id="etat" name="etat" required>
                    <?php foreach ($etatsExemplaire as $etat): ?>
                        <option value="<?= escapeView($etat) ?>"><?= escapeView(getLibelleEtatExemplaire($etat)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn secondary" type="submit">Ajouter un exemplaire</button>
        </form>

        <?php if ($exemplaires === []): ?>
            <p class="empty-state">Aucun exemplaire. Ajoutez-en pour rendre le livre empruntable.</p>
        <?php else: ?>
            <div class="exemplaire-list">
                <?php foreach ($exemplaires as $exemplaire): ?>
                    <div class="exemplaire-row">
                        <form method="post"
                              action="<?= escapeView($baseUrl) ?>bibliothecaire/livres/<?= (int) $livre['id'] ?>/exemplaires/<?= (int) $exemplaire['id'] ?>"
                              class="exemplaire-form">
                            <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                            <div>
                                <label>Code</label>
                                <input type="text" name="codeInventaire" required value="<?= escapeView((string) $exemplaire['code_inventaire']) ?>">
                            </div>
                            <div>
                                <label>État</label>
                                <select name="etat">
                                    <?php foreach ($etatsExemplaire as $etat): ?>
                                        <option value="<?= escapeView($etat) ?>" <?= $exemplaire['etat'] === $etat ? 'selected' : '' ?>>
                                            <?= escapeView(getLibelleEtatExemplaire($etat)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <label class="checkbox">
                                <input type="checkbox" name="disponible" value="1" <?= (int) $exemplaire['disponible'] === 1 ? 'checked' : '' ?>>
                                Disponible
                            </label>
                            <button class="btn small" type="submit">Mettre à jour</button>
                        </form>

                        <form method="post"
                              action="<?= escapeView($baseUrl) ?>bibliothecaire/livres/<?= (int) $livre['id'] ?>/exemplaires/<?= (int) $exemplaire['id'] ?>/supprimer"
                              onsubmit="return confirm('Supprimer cet exemplaire ?');">
                            <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                            <button class="btn ghost small" type="submit">Supprimer</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php $pagination = $paginationExemplaires; require __DIR__ . '/../_partials/pagination.php'; ?>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/../espace/_footer.php'; ?>

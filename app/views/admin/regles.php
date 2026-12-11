<?php require __DIR__ . '/../espace/_header.php'; ?>

<div class="page-head">
    <div>
        <h1>Règles de prêt</h1>
        <p class="sub">Ces valeurs sont utilisées par les formulaires et le calcul des retards.</p>
    </div>
</div>

<?php renderFlashMessages($flashMessages); ?>

<section class="panel">
    <form method="post" action="<?= escapeView($baseUrl) ?>admin/regles" class="form">
        <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">

        <div class="form-row">
            <div>
                <label for="duree_emprunt_jours">Durée maximale d'un emprunt (jours)</label>
                <input id="duree_emprunt_jours" type="number" min="1" name="duree_emprunt_jours" required
                       value="<?= escapeView((string) $regles['duree_emprunt_jours']) ?>">
                <?php if (isset($erreurs['duree_emprunt_jours'])): ?>
                    <p class="field-error"><?= escapeView($erreurs['duree_emprunt_jours']) ?></p>
                <?php endif; ?>
            </div>
            <div>
                <label for="quota_emprunts">Nombre maximum de prêts ouverts par membre</label>
                <input id="quota_emprunts" type="number" min="1" name="quota_emprunts" required
                       value="<?= escapeView((string) $regles['quota_emprunts']) ?>">
                <?php if (isset($erreurs['quota_emprunts'])): ?>
                    <p class="field-error"><?= escapeView($erreurs['quota_emprunts']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-row">
            <div>
                <label for="duree_prolongation_jours">Durée d'une prolongation (jours)</label>
                <input id="duree_prolongation_jours" type="number" min="1" name="duree_prolongation_jours" required
                       value="<?= escapeView((string) $regles['duree_prolongation_jours']) ?>">
                <?php if (isset($erreurs['duree_prolongation_jours'])): ?>
                    <p class="field-error"><?= escapeView($erreurs['duree_prolongation_jours']) ?></p>
                <?php endif; ?>
            </div>
            <div>
                <label for="max_renouvellements">Nombre maximal de prolongations</label>
                <input id="max_renouvellements" type="number" min="0" name="max_renouvellements" required
                       value="<?= escapeView((string) $regles['max_renouvellements']) ?>">
                <?php if (isset($erreurs['max_renouvellements'])): ?>
                    <p class="field-error"><?= escapeView($erreurs['max_renouvellements']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div>
            <label for="penalite_par_jour">Pénalité par jour de retard (EUR)</label>
            <input id="penalite_par_jour" type="number" min="0" step="0.01" name="penalite_par_jour" required
                   value="<?= escapeView((string) $regles['penalite_par_jour']) ?>">
            <?php if (isset($erreurs['penalite_par_jour'])): ?>
                <p class="field-error"><?= escapeView($erreurs['penalite_par_jour']) ?></p>
            <?php endif; ?>
        </div>

        <div>
            <label for="seuil_stock_bas">Seuil d’alerte de stock bas (exemplaires disponibles)</label>
            <input id="seuil_stock_bas" type="number" min="0" name="seuil_stock_bas" required
                   value="<?= escapeView((string) $regles['seuil_stock_bas']) ?>">
            <?php if (isset($erreurs['seuil_stock_bas'])): ?>
                <p class="field-error"><?= escapeView($erreurs['seuil_stock_bas']) ?></p>
            <?php endif; ?>
        </div>

        <button class="btn" type="submit">Enregistrer les règles</button>
    </form>
</section>

<?php require __DIR__ . '/../espace/_footer.php'; ?>

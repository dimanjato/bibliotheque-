<?php require __DIR__ . '/../espace/_header.php'; ?>

<div class="page-head">
    <div>
        <h1><?= escapeView($titrePage) ?></h1>
        <p class="sub">Ajoutez cette information au catalogue de la bibliothèque.</p>
    </div>
    <a class="btn ghost" href="<?= escapeView($baseUrl . $urlRetour) ?>">← Retour</a>
</div>

<?php renderFlashMessages($flashMessages); ?>

<section class="panel">
    <form method="post" action="<?= escapeView($baseUrl . $actionFormulaire) ?>" class="form">
        <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
        <input type="hidden" name="idLivre" value="<?= (int) $idLivre ?>">

        <?php if ($type === 'auteur'): ?>
            <div class="form-row">
                <div>
                    <label for="nom">Nom</label>
                    <input id="nom" type="text" name="nom" required>
                </div>
                <div>
                    <label for="prenom">Prénom</label>
                    <input id="prenom" type="text" name="prenom">
                </div>
            </div>
            <button class="btn" type="submit">Ajouter l’auteur</button>
        <?php else: ?>
            <label for="nom">Nom de l’éditeur</label>
            <input id="nom" type="text" name="nom" required>
            <button class="btn" type="submit">Ajouter l’éditeur</button>
        <?php endif; ?>
    </form>
</section>

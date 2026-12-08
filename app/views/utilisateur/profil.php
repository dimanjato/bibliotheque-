<?php require __DIR__ . '/../espace/_header.php'; ?>
<?php
$valeurNom = $anciennesValeurs['nomUtilisateur'] ?? (string) $utilisateur['nom'];
$valeurEmail = $anciennesValeurs['emailUtilisateur'] ?? (string) $utilisateur['email'];
$valeurTelephone = $anciennesValeurs['telephone'] ?? (string) ($utilisateur['telephone'] ?? '');
$valeurAdresse = $anciennesValeurs['adresse'] ?? (string) ($utilisateur['adresse'] ?? '');
?>

<div class="page-head">
    <div>
        <h1>Mon profil</h1>
        <p class="sub">Mettez à jour vos informations personnelles et votre mot de passe.</p>
    </div>
</div>

<?php renderFlashMessages($flashMessages); ?>

<div class="two-columns">
    <section class="panel">
        <h2>Informations personnelles</h2>

        <form method="post" action="<?= escapeView($baseUrl) ?>utilisateur/profil" class="form">
            <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">

            <label for="nomUtilisateur">Nom complet</label>
            <input id="nomUtilisateur" type="text" name="nomUtilisateur" required
                   value="<?= escapeView($valeurNom) ?>">
            <?php if (isset($erreurs['nomUtilisateur'])): ?>
                <p class="field-error"><?= escapeView($erreurs['nomUtilisateur']) ?></p>
            <?php endif; ?>

            <label for="emailUtilisateur">Email</label>
            <input id="emailUtilisateur" type="email" name="emailUtilisateur" required
                   value="<?= escapeView($valeurEmail) ?>">
            <?php if (isset($erreurs['emailUtilisateur'])): ?>
                <p class="field-error"><?= escapeView($erreurs['emailUtilisateur']) ?></p>
            <?php endif; ?>

            <label for="telephone">Téléphone</label>
            <input id="telephone" type="text" name="telephone"
                   value="<?= escapeView($valeurTelephone) ?>">

            <label for="adresse">Adresse</label>
            <textarea id="adresse" name="adresse" rows="3"><?= escapeView($valeurAdresse) ?></textarea>

            <button class="btn" type="submit">Enregistrer les informations</button>
        </form>
    </section>

    <section class="panel">
        <h2>Changer le mot de passe</h2>

        <form method="post" action="<?= escapeView($baseUrl) ?>utilisateur/profil/mot-de-passe" class="form">
            <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">

            <label for="motDePasseActuel">Mot de passe actuel</label>
            <input id="motDePasseActuel" type="password" name="motDePasseActuel" required>
            <?php if (isset($erreursMotDePasse['motDePasseActuel'])): ?>
                <p class="field-error"><?= escapeView($erreursMotDePasse['motDePasseActuel']) ?></p>
            <?php endif; ?>

            <label for="nouveauMotDePasse">Nouveau mot de passe</label>
            <input id="nouveauMotDePasse" type="password" name="nouveauMotDePasse" required minlength="6">
            <?php if (isset($erreursMotDePasse['nouveauMotDePasse'])): ?>
                <p class="field-error"><?= escapeView($erreursMotDePasse['nouveauMotDePasse']) ?></p>
            <?php endif; ?>

            <label for="confirmationMotDePasse">Confirmation</label>
            <input id="confirmationMotDePasse" type="password" name="confirmationMotDePasse" required minlength="6">
            <?php if (isset($erreursMotDePasse['confirmationMotDePasse'])): ?>
                <p class="field-error"><?= escapeView($erreursMotDePasse['confirmationMotDePasse']) ?></p>
            <?php endif; ?>

            <button class="btn secondary" type="submit">Mettre à jour le mot de passe</button>
        </form>
    </section>
</div>

<section class="panel">
    <div class="panel-head">
        <h2>Pénalités</h2>
        <span class="pill <?= (float) $totalPenalites > 0 ? 'red' : 'green' ?>">
            Total : <?= escapeView(formatMontant((float) $totalPenalites)) ?>
        </span>
    </div>

    <?php if ($penalites === []): ?>
        <p class="empty-state">Aucune pénalité enregistrée.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Livre</th>
                        <th>Retour effectif</th>
                        <th>Pénalité</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($penalites as $penalite): ?>
                        <tr>
                            <td><?= escapeView((string) $penalite['titre']) ?></td>
                            <td><?= escapeView(formatDateFr($penalite['date_retour_effective'] ?? null)) ?></td>
                            <td><?= escapeView(formatMontant((float) ($penalite['penalite'] ?? 0))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php require __DIR__ . '/../_partials/pagination.php'; ?>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../espace/_footer.php'; ?>

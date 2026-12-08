<?php require __DIR__ . '/_header.php'; ?>

<h1 class="auth-title">Créer un compte</h1>
<p class="sub">Inscrivez-vous pour emprunter des livres et suivre vos lectures.</p>

<?php renderFlashMessages($flashMessages ?? []); ?>

<?php if (!empty($erreurs['general'])): ?>
    <div class="alert alert-error"><?= escapeView($erreurs['general']) ?></div>
<?php endif; ?>

<form class="form-grid auth-form" method="post" action="<?= escapeView($baseUrl) ?>inscription" novalidate>
    <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">

    <div class="field full">
        <label for="nomUtilisateur">Nom</label>
        <input type="text" id="nomUtilisateur" name="nomUtilisateur"
               value="<?= escapeView($anciennesValeurs['nomUtilisateur'] ?? '') ?>" autocomplete="name" required>
        <?php if (!empty($erreurs['nomUtilisateur'])): ?>
            <p class="field-error"><?= escapeView($erreurs['nomUtilisateur']) ?></p>
        <?php endif; ?>
    </div>

    <div class="field full">
        <label for="emailUtilisateur">Email</label>
        <input type="email" id="emailUtilisateur" name="emailUtilisateur"
               value="<?= escapeView($anciennesValeurs['emailUtilisateur'] ?? '') ?>" autocomplete="email" required>
        <?php if (!empty($erreurs['emailUtilisateur'])): ?>
            <p class="field-error"><?= escapeView($erreurs['emailUtilisateur']) ?></p>
        <?php endif; ?>
    </div>

    <div class="field full">
        <label for="motDePasse">Mot de passe</label>
        <div class="password-input">
            <input type="password" id="motDePasse" name="motDePasse" autocomplete="new-password" minlength="6" required>
            <button type="button" class="password-toggle" data-toggle-password>Afficher</button>
        </div>
        <?php if (!empty($erreurs['motDePasse'])): ?>
            <p class="field-error"><?= escapeView($erreurs['motDePasse']) ?></p>
        <?php endif; ?>
    </div>

    <div class="field full">
        <label for="confirmationMotDePasse">Confirmer le mot de passe</label>
        <div class="password-input">
            <input type="password" id="confirmationMotDePasse" name="confirmationMotDePasse" autocomplete="new-password" minlength="6" required>
            <button type="button" class="password-toggle" data-toggle-password>Afficher</button>
        </div>
        <?php if (!empty($erreurs['confirmationMotDePasse'])): ?>
            <p class="field-error"><?= escapeView($erreurs['confirmationMotDePasse']) ?></p>
        <?php endif; ?>
    </div>

    <div class="field full">
        <button class="btn" type="submit">S'inscrire</button>
    </div>
</form>

<p class="auth-switch">Déjà un compte ? <a href="<?= escapeView($baseUrl) ?>connexion">Se connecter</a></p>

<?php require __DIR__ . '/_footer.php'; ?>

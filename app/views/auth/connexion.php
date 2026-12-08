<?php require __DIR__ . '/_header.php'; ?>

<h1 class="auth-title">Connexion</h1>
<p class="sub">Accédez à votre espace personnel.</p>

<?php renderFlashMessages($flashMessages ?? []); ?>

<?php if (!empty($erreur)): ?>
    <div class="alert alert-error"><?= escapeView($erreur) ?></div>
<?php endif; ?>

<form class="form-grid auth-form" method="post" action="<?= escapeView($baseUrl) ?>connexion" novalidate>
    <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">

    <div class="field full">
        <label for="emailUtilisateur">Email</label>
        <input type="email" id="emailUtilisateur" name="emailUtilisateur"
               value="<?= escapeView($emailUtilisateur ?? '') ?>" autocomplete="email" required>
    </div>

    <div class="field full">
        <label for="motDePasse">Mot de passe</label>
        <div class="password-input">
            <input type="password" id="motDePasse" name="motDePasse" autocomplete="current-password" required>
            <button type="button" class="password-toggle" data-toggle-password>Afficher</button>
        </div>
    </div>

    <div class="field full">
        <button class="btn" type="submit">Se connecter</button>
    </div>
</form>

<p class="auth-switch">
    <a href="<?= escapeView($baseUrl) ?>mot-de-passe-oublie">Mot de passe oublié ?</a>
    <span class="sep">·</span>
    <a href="<?= escapeView($baseUrl) ?>inscription">Créer un compte</a>
</p>

<?php require __DIR__ . '/_footer.php'; ?>

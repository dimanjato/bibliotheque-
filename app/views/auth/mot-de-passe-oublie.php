<?php require __DIR__ . '/_header.php'; ?>

<?php
$etapeCourante = $etape ?? 'demande';
$erreurs = $erreurs ?? [];
$message = $message ?? '';
$codeAuth = $codeAuth ?? '';
$emailUtilisateur = $emailUtilisateur ?? '';
?>

<?php if ($etapeCourante === 'demande'): ?>

    <h1 class="auth-title">Mot de passe oublié</h1>
    <p class="sub">Saisissez votre email pour recevoir un code de réinitialisation.</p>

    <?php renderFlashMessages($flashMessages ?? []); ?>
    <?php if (!empty($message)): ?>
        <div class="alert alert-info"><?= escapeView($message) ?></div>
    <?php endif; ?>

    <form class="form-grid auth-form" method="post" action="<?= escapeView($baseUrl) ?>mot-de-passe-oublie" novalidate>
        <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">

        <div class="field full">
            <label for="emailUtilisateur">Email</label>
            <input type="email" id="emailUtilisateur" name="emailUtilisateur"
                   value="<?= escapeView($emailUtilisateur ?? '') ?>" autocomplete="email" required>
            <?php if (!empty($erreurs['emailUtilisateur'])): ?>
                <p class="field-error"><?= escapeView($erreurs['emailUtilisateur']) ?></p>
            <?php endif; ?>
        </div>

        <div class="field full">
            <button class="btn" type="submit">Recevoir un code</button>
        </div>
    </form>

    <p class="auth-switch">
        <a href="<?= escapeView($baseUrl) ?>connexion">Retour à la connexion</a>
    </p>

<?php else: ?>

    <h1 class="auth-title">Réinitialiser le mot de passe</h1>
    <p class="sub">Le code est valable pendant 3 minutes.</p>

    <?php renderFlashMessages($flashMessages ?? []); ?>

    <?php if (!empty($message)): ?>
        <div class="alert alert-info"><?= escapeView($message) ?></div>
    <?php endif; ?>

    <?php if (!empty($codeAuth)): ?>
        <div class="token-box">
            <span>Votre code :</span>
            <strong><?= escapeView($codeAuth) ?></strong>
            <small>Démonstration : en production ce code serait envoyé par email.</small>
        </div>
    <?php endif; ?>

    <?php if (!empty($erreurs['general'])): ?>
        <div class="alert alert-error"><?= escapeView($erreurs['general']) ?></div>
    <?php endif; ?>

    <form class="form-grid auth-form" method="post" action="<?= escapeView($baseUrl) ?>reinitialiser-mot-de-passe" novalidate>
        <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
        <input type="hidden" name="emailUtilisateur" value="<?= escapeView($emailUtilisateur) ?>">

        <div class="field full">
            <label for="codeAuth">Code de réinitialisation</label>
            <input type="text" id="codeAuth" name="codeAuth" inputmode="numeric" autocomplete="one-time-code" required>
            <?php if (!empty($erreurs['codeAuth'])): ?>
                <p class="field-error"><?= escapeView($erreurs['codeAuth']) ?></p>
            <?php endif; ?>
        </div>

        <div class="field full">
            <label for="motDePasse">Nouveau mot de passe</label>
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
            <button class="btn" type="submit">Réinitialiser le mot de passe</button>
        </div>
    </form>

<?php endif; ?>

<?php require __DIR__ . '/_footer.php'; ?>

<?php
$baseUrl = isset($baseUrl) ? (string) $baseUrl : '/';
$estConnecte = isset($estConnecte) ? (bool) $estConnecte : false;
$nomUtilisateur = isset($nomUtilisateur) ? (string) $nomUtilisateur : '';
$csrfToken = isset($csrfToken) ? (string) $csrfToken : '';
$cspNonce = isset($cspNonce) ? (string) $cspNonce : '';
$flashMessages = isset($flashMessages) && is_array($flashMessages) ? $flashMessages : [];
$titrePage = 'Accueil';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bibliothèque Gestion</title>
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="brand">📚 Bibliothèque Gestion</div>
        <div class="top-right auth-nav">
            <?php if ($estConnecte): ?>
                <span>Bonjour, <?= htmlspecialchars($nomUtilisateur, ENT_QUOTES, 'UTF-8') ?></span>
                <form method="post" action="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>deconnexion">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="btn ghost" type="submit">Déconnexion</button>
                </form>
            <?php else: ?>
                <a class="btn ghost" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>connexion">Connexion</a>
                <a class="btn secondary" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>inscription">Inscription</a>
            <?php endif; ?>
        </div>
    </header>
    <main class="main auth-main">
        <section class="auth-card">
            <h1 class="auth-title">Bienvenue</h1>
            <p class="sub">Application de gestion de bibliothèque.</p>

            <?php foreach ($flashMessages as $messageFlash): ?>
                <?php $typeClasse = ($messageFlash['type'] ?? 'error') === 'success' ? 'success' : 'error'; ?>
                <div class="alert alert-<?= htmlspecialchars($typeClasse, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars((string) ($messageFlash['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endforeach; ?>

            <?php if ($estConnecte): ?>
                <p class="sub">Vous êtes connecté. Les modules d'emprunt et de catalogue arriveront ensuite.</p>
            <?php else: ?>
                <p class="sub">Connectez-vous ou créez un compte pour continuer.</p>
                <p class="auth-switch">
                    <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>connexion">Se connecter</a>
                    <span class="sep">·</span>
                    <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>inscription">Créer un compte</a>
                </p>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>

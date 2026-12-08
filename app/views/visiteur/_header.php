<?php require_once __DIR__ . '/_helpers.php'; ?>
<?php
$titrePage = isset($titrePage) ? (string) $titrePage : 'Bibliothèque';
$baseUrl = isset($baseUrl) ? (string) $baseUrl : '/';
$cspNonce = isset($cspNonce) ? (string) $cspNonce : '';
$estConnecte = isset($estConnecte) ? (bool) $estConnecte : false;
$nomUtilisateur = isset($nomUtilisateur) ? (string) $nomUtilisateur : '';
$roleUtilisateur = isset($roleUtilisateur) ? (string) $roleUtilisateur : '';
$csrfToken = isset($csrfToken) ? (string) $csrfToken : '';
$urlEspace = $roleUtilisateur === 'Administrateur'
    ? $baseUrl . 'admin'
    : ($roleUtilisateur === 'Bibliothecaire' ? $baseUrl . 'bibliothecaire' : $baseUrl . 'utilisateur');
$navActive = isset($navActive) ? (string) $navActive : '';
$flashMessages = isset($flashMessages) && is_array($flashMessages) ? $flashMessages : [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeView($titrePage) ?> - Bibliothèque Gestion</title>
    <link rel="stylesheet" href="<?= escapeView($baseUrl) ?>css/style.css">
</head>
<body data-role="visiteur">
    <header class="topbar">
        <button class="menu-btn" type="button" aria-label="Ouvrir le menu">☰</button>
        <div class="brand">📚 Bibliothèque Gestion</div>
        <div class="top-right auth-nav">
            <?php if ($estConnecte): ?>
                <span>Bonjour, <?= escapeView($nomUtilisateur) ?></span>
                <a class="btn ghost" href="<?= escapeView($urlEspace) ?>">Mon espace</a>
            <?php else: ?>
                <a class="btn ghost" href="<?= escapeView($baseUrl) ?>connexion">Connexion</a>
                <a class="btn secondary" href="<?= escapeView($baseUrl) ?>inscription">Inscription</a>
            <?php endif; ?>
        </div>
    </header>

    <aside class="drawer" id="drawer">
        <div class="drawer-head">
            <span>📚 Bibliothèque</span>
            <button class="close-btn" type="button" aria-label="Fermer le menu">×</button>
        </div>

        <div class="nav-label">Navigation</div>
        <a class="nav-link <?= $navActive === 'accueil' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>">⌂ Accueil</a>
        <a class="nav-link <?= $navActive === 'catalogue' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>catalogue">▤ Catalogue</a>
        <a class="nav-link <?= $navActive === 'informations' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>informations">ℹ Informations pratiques</a>

        <div class="nav-label">Compte</div>
        <?php if ($estConnecte): ?>
            <a class="nav-link" href="<?= escapeView($urlEspace) ?>">⌂ Mon espace</a>
            <form method="post" action="<?= escapeView($baseUrl) ?>deconnexion">
                <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                <button class="nav-link nav-button" type="submit">↪ Déconnexion</button>
            </form>
        <?php else: ?>
            <a class="nav-link" href="<?= escapeView($baseUrl) ?>connexion">↪ Connexion</a>
            <a class="nav-link" href="<?= escapeView($baseUrl) ?>inscription">＋ Créer un compte</a>
        <?php endif; ?>

        <div class="drawer-note">Consultation libre du catalogue. L'emprunt est réservé aux membres connectés.</div>
    </aside>
    <div class="drawer-backdrop"></div>

    <main class="main">

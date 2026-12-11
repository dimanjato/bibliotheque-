<?php require_once __DIR__ . '/_helpers.php'; ?>
<?php
$titrePage = isset($titrePage) ? (string) $titrePage : 'Espace membre';
$baseUrl = isset($baseUrl) ? (string) $baseUrl : '/';
$cspNonce = isset($cspNonce) ? (string) $cspNonce : '';
$estConnecte = isset($estConnecte) ? (bool) $estConnecte : false;
$nomUtilisateur = isset($nomUtilisateur) ? (string) $nomUtilisateur : '';
$roleUtilisateur = isset($roleUtilisateur) ? (string) $roleUtilisateur : '';
$statutUtilisateur = isset($statutUtilisateur) ? (string) $statutUtilisateur : '';
$csrfToken = isset($csrfToken) ? (string) $csrfToken : '';
$navActive = isset($navActive) ? (string) $navActive : '';
$flashMessages = isset($flashMessages) && is_array($flashMessages) ? $flashMessages : [];
$estAdministrateur = $roleUtilisateur === 'Administrateur';
$estBibliothecaire = $roleUtilisateur === 'Bibliothecaire';
$estStaff = $estBibliothecaire || $estAdministrateur;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeView($titrePage) ?> - Bibliothèque Gestion</title>
    <link rel="stylesheet" href="<?= escapeView($baseUrl) ?>css/style.css">
</head>
<body data-role="<?= $estAdministrateur ? 'administrateur' : ($estBibliothecaire ? 'bibliothecaire' : 'utilisateur') ?>">
    <header class="topbar">
        <button class="menu-btn" type="button" aria-label="Ouvrir le menu">☰</button>
        <div class="brand">
            📚 <?= $estAdministrateur ? 'Espace administrateur' : ($estBibliothecaire ? 'Espace bibliothécaire' : 'Mon espace') ?>
        </div>
        <div class="top-right auth-nav">
            <span>Bonjour, <?= escapeView($nomUtilisateur) ?></span>
            <span class="pill <?= $statutUtilisateur === 'actif' ? 'green' : 'orange' ?>">
                <?= escapeView($roleUtilisateur) ?>
            </span>
        </div>
    </header>

    <aside class="drawer" id="drawer">
        <div class="drawer-head">
            <span>📚 Bibliothèque</span>
            <button class="close-btn" type="button" aria-label="Fermer le menu">×</button>
        </div>

        <?php if ($estAdministrateur): ?>
            <div class="nav-label">Administration</div>
            <a class="nav-link <?= $navActive === 'tableau-de-bord' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>admin">⌂ Tableau de bord</a>
            <a class="nav-link <?= $navActive === 'comptes' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>admin/comptes">👤 Comptes staff</a>
            <a class="nav-link <?= $navActive === 'regles' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>admin/regles">⚙ Règles de prêt</a>
            <a class="nav-link <?= $navActive === 'catalogue-administration' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>admin/catalogue">▤ Catégories et rayons</a>
            <a class="nav-link <?= $navActive === 'livres' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>bibliothecaire/livres">▤ Livres &amp; exemplaires</a>
            <a class="nav-link <?= $navActive === 'corbeille-admin' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>admin/livres/corbeille">🗑 Corbeille définitive</a>
        <?php elseif ($estStaff): ?>
            <div class="nav-label">Bibliothèque</div>
            <a class="nav-link <?= $navActive === 'tableau-de-bord' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>bibliothecaire">⌂ Tableau de bord</a>
            <a class="nav-link <?= $navActive === 'livres' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>bibliothecaire/livres">▤ Livres &amp; exemplaires</a>
            <a class="nav-link" href="<?= escapeView($baseUrl) ?>bibliothecaire/livres/corbeille">🗑 Corbeille</a>
            <a class="nav-link <?= $navActive === 'emprunts' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>bibliothecaire/emprunts">⇄ Emprunts</a>
            <a class="nav-link <?= $navActive === 'membres' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>bibliothecaire/membres">👤 Membres</a>
        <?php else: ?>
            <div class="nav-label">Mon espace</div>
            <a class="nav-link <?= $navActive === 'tableau-de-bord' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>utilisateur">⌂ Tableau de bord</a>
            <a class="nav-link <?= $navActive === 'emprunts' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>utilisateur/emprunts">⇄ Mes emprunts</a>
            <a class="nav-link <?= $navActive === 'panier' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>utilisateur/panier">🛒 Panier (<?= (int) $nombreLivresPanier ?>)</a>
            <a class="nav-link <?= $navActive === 'favoris' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>utilisateur/favoris">★ Mes favoris</a>
            <a class="nav-link <?= $navActive === 'profil' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>utilisateur/profil">⚙ Mon profil</a>
        <?php endif; ?>

        <div class="nav-label">Catalogue</div>
        <a class="nav-link <?= $navActive === 'catalogue' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>catalogue">▤ Catalogue</a>
        <a class="nav-link <?= $navActive === 'informations' ? 'active' : '' ?>" href="<?= escapeView($baseUrl) ?>informations">ℹ Informations pratiques</a>

        <div class="nav-label">Compte</div>
        <form method="post" action="<?= escapeView($baseUrl) ?>deconnexion">
            <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
            <button class="nav-link nav-button" type="submit">↪ Déconnexion</button>
        </form>

        <?php if ($statutUtilisateur !== 'actif' && !$estStaff): ?>
            <div class="drawer-note">Votre compte est en attente de validation : l'emprunt sera disponible après accord d'un bibliothécaire.</div>
        <?php endif; ?>
    </aside>
    <div class="drawer-backdrop"></div>

    <main class="main">

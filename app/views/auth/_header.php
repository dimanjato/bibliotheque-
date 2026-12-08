<?php require_once __DIR__ . '/_helpers.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeView($titrePage ?? 'Authentification') ?> - Bibliothèque Gestion</title>
    <link rel="stylesheet" href="<?= escapeView($baseUrl) ?>css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="brand">📚 Bibliothèque Gestion</div>
        <div class="top-right auth-nav">
            <a class="btn ghost" href="<?= escapeView($baseUrl) ?>connexion">Connexion</a>
            <a class="btn secondary" href="<?= escapeView($baseUrl) ?>inscription">Inscription</a>
        </div>
    </header>
    <main class="main auth-main">
        <section class="auth-card">

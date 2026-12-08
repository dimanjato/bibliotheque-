<?php require __DIR__ . '/_header.php'; ?>

<div class="page-head">
    <div>
        <h1>Informations pratiques</h1>
        <p class="sub">Horaires, adresse, règlement et conditions d'adhésion.</p>
    </div>
</div>

<?php renderFlashMessages($flashMessages); ?>

<div class="info-grid">
    <section class="panel">
        <h2>Horaires d'ouverture</h2>
        <ul class="info-list">
            <li><span>Lundi - Vendredi</span><b>09h00 - 18h00</b></li>
            <li><span>Samedi</span><b>09h00 - 13h00</b></li>
            <li><span>Dimanche et jours fériés</span><b>Fermé</b></li>
        </ul>
    </section>

    <section class="panel">
        <h2>Adresse et contact</h2>
        <p class="info-text">
            Bibliothèque Municipale<br>
            12 rue des Livres<br>
            75000 Paris
        </p>
        <p class="info-text">
            Téléphone : 01 23 45 67 89<br>
            Email : contact@bibliotheque.example
        </p>
    </section>

    <section class="panel">
        <h2>Règlement intérieur</h2>
        <ul class="info-list">
            <li>Le silence est demandé dans les espaces de lecture.</li>
            <li>Les documents doivent être rendus dans l'état où ils ont été prêtés.</li>
            <li>Tout retard peut entraîner une suspension temporaire du prêt.</li>
            <li>La nourriture et les boissons sont interdites près des rayonnages.</li>
        </ul>
    </section>

    <section class="panel">
        <h2>Conditions d'adhésion</h2>
        <ul class="info-list">
            <li>L'inscription est gratuite pour les habitants de la commune.</li>
            <li>Un justificatif de domicile et une pièce d'identité sont demandés.</li>
            <li>L'adhésion est validée par un bibliothécaire.</li>
            <li>Le nombre d'emprunts simultanés est limité et défini par la bibliothèque.</li>
        </ul>
        <?php if (!$estConnecte): ?>
            <a class="btn" href="<?= escapeView($baseUrl) ?>inscription">Créer un compte</a>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/_footer.php'; ?>

<?php require __DIR__ . '/../espace/_header.php'; ?>
<?php
$valeurNom = $anciennesValeurs['nomUtilisateur'] ?? '';
$valeurEmail = $anciennesValeurs['emailUtilisateur'] ?? '';
$valeurRole = $anciennesValeurs['nomRole'] ?? 'Bibliothecaire';
?>

<div class="page-head">
    <div>
        <h1>Comptes staff</h1>
        <p class="sub">Créez des comptes actifs ou retirez les comptes staff inutilisés.</p>
    </div>
</div>

<?php renderFlashMessages($flashMessages); ?>

<div class="two-columns">
    <section class="panel">
        <h2>Créer un compte staff</h2>
        <form method="post" action="<?= escapeView($baseUrl) ?>admin/comptes" class="form">
            <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">

            <label for="nomUtilisateur">Nom complet</label>
            <input id="nomUtilisateur" type="text" name="nomUtilisateur" required value="<?= escapeView($valeurNom) ?>">
            <?php if (isset($erreurs['nomUtilisateur'])): ?>
                <p class="field-error"><?= escapeView($erreurs['nomUtilisateur']) ?></p>
            <?php endif; ?>

            <label for="emailUtilisateur">Email</label>
            <input id="emailUtilisateur" type="email" name="emailUtilisateur" required value="<?= escapeView($valeurEmail) ?>">
            <?php if (isset($erreurs['emailUtilisateur'])): ?>
                <p class="field-error"><?= escapeView($erreurs['emailUtilisateur']) ?></p>
            <?php endif; ?>

            <label for="motDePasse">Mot de passe temporaire</label>
            <input id="motDePasse" type="password" name="motDePasse" required minlength="8">
            <?php if (isset($erreurs['motDePasse'])): ?>
                <p class="field-error"><?= escapeView($erreurs['motDePasse']) ?></p>
            <?php endif; ?>

            <label for="nomRole">Rôle</label>
            <select id="nomRole" name="nomRole" required>
                <?php foreach ($rolesStaff as $nomRole): ?>
                    <option value="<?= escapeView($nomRole) ?>" <?= $valeurRole === $nomRole ? 'selected' : '' ?>>
                        <?= escapeView($nomRole) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($erreurs['nomRole'])): ?>
                <p class="field-error"><?= escapeView($erreurs['nomRole']) ?></p>
            <?php endif; ?>

            <button class="btn" type="submit">Créer le compte</button>
        </form>
    </section>

    <section class="panel">
        <h2>Règles de suppression</h2>
        <ul class="info-list">
            <li>Le compte administrateur actuellement connecté ne peut pas être supprimé.</li>
            <li>Le dernier administrateur doit être conservé.</li>
            <li>Un compte ayant des emprunts, avis, favoris ou un dossier employé doit être conservé.</li>
        </ul>
    </section>
</div>

<section class="panel">
    <h2>Comptes existants</h2>
    <?php if ($comptesStaff === []): ?>
        <p class="empty-state">Aucun compte staff enregistré.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <?php
                        $trierCompteUrl = function (string $colonne) use ($baseUrl, $tri, $ordre): string {
                            $nouvelOrdre = $tri === $colonne && $ordre !== 'desc' ? 'desc' : 'asc';
                            return $baseUrl . 'admin/comptes?' . http_build_query(['tri' => $colonne, 'ordre' => $nouvelOrdre]);
                        };
                        ?>
                        <th><a href="<?= escapeView($trierCompteUrl('nom')) ?>">Nom <?= $tri === 'nom' ? ($ordre === 'desc' ? '↓' : '↑') : '' ?></a></th>
                        <th><a href="<?= escapeView($trierCompteUrl('email')) ?>">Email <?= $tri === 'email' ? ($ordre === 'desc' ? '↓' : '↑') : '' ?></a></th>
                        <th><a href="<?= escapeView($trierCompteUrl('role')) ?>">Rôle <?= $tri === 'role' ? ($ordre === 'desc' ? '↓' : '↑') : '' ?></a></th>
                        <th><a href="<?= escapeView($trierCompteUrl('statut')) ?>">Statut <?= $tri === 'statut' ? ($ordre === 'desc' ? '↓' : '↑') : '' ?></a></th>
                        <th><a href="<?= escapeView($trierCompteUrl('inscription')) ?>">Inscription <?= $tri === 'inscription' ? ($ordre === 'desc' ? '↓' : '↑') : '' ?></a></th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($comptesStaff as $compte): ?>
                        <tr>
                            <td><?= escapeView((string) $compte['nom']) ?></td>
                            <td><?= escapeView((string) $compte['email']) ?></td>
                            <td><?= escapeView((string) $compte['role_nom']) ?></td>
                            <td><?php renderStatutCompte((string) $compte['statut']); ?></td>
                            <td><?= escapeView(formatDateFr($compte['date_inscription'] ?? null)) ?></td>
                            <td>
                                <?php if ((int) $compte['id'] !== $idAdministrateurConnecte): ?>
                                    <form method="post"
                                          action="<?= escapeView($baseUrl) ?>admin/comptes/<?= (int) $compte['id'] ?>/supprimer"
                                          onsubmit="return confirm('Supprimer ce compte staff ?');">
                                        <input type="hidden" name="csrf_token" value="<?= escapeView($csrfToken) ?>">
                                        <button class="btn danger small" type="submit">Supprimer</button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted">Compte connecté</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../espace/_footer.php'; ?>

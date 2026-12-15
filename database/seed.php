<?php
// database/seed.php

$dbDir = __DIR__;
$dbFile = $dbDir . '/bibliotheque.sqlite';

if (!file_exists($dbFile)) {
    fwrite(STDERR, "Erreur : La base {$dbFile} n'existe pas. Lancez d'abord : php database/init.php\n");
    exit(1);
}

$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON;');

$pdo->beginTransaction();

try {
    // 1. TABLE ROLE (correspondance exacte avec la base)
    $roles = [
        1 => 'Visiteur',
        2 => 'Utilisateur',
        3 => 'Bibliothecaire',
        4 => 'Administrateur',
    ];
    $stmtRole = $pdo->prepare('INSERT OR IGNORE INTO role (id, nom) VALUES (:id, :nom)');
    foreach ($roles as $id => $nom) {
        $stmtRole->execute([':id' => $id, ':nom' => $nom]);
    }

    // 2. TABLE UTILISATEUR (mot de passe commun : password123)
    $pwdHash = password_hash('password123', PASSWORD_DEFAULT);
    $now = '2026-12-08 02:32:47';

    $utilisateurs = [
        [
            'nom'              => 'admin',
            'email'            => 'admin@test.com',
            'pwd_hash'         => $pwdHash,
            'id_role'          => 4, // Administrateur
            'statut'           => 'actif',
            'telephone'        => null,
            'adresse'          => null,
            'date_inscription' => $now,
            'motif_blocage'    => null,
        ],
        [
            'nom'              => 'Bibliothecaire Demo',
            'email'            => 'bibliothecaire@test.com',
            'pwd_hash'         => $pwdHash,
            'id_role'          => 3, // Bibliothecaire
            'statut'           => 'actif',
            'telephone'        => null,
            'adresse'          => null,
            'date_inscription' => $now,
            'motif_blocage'    => null,
        ],
        [
            'nom'              => 'Lecteur Demo',
            'email'            => 'lecteur@test.com',
            'pwd_hash'         => $pwdHash,
            'id_role'          => 2, // Utilisateur
            'statut'           => 'bloque',
            'telephone'        => null,
            'adresse'          => null,
            'date_inscription' => $now,
            'motif_blocage'    => 'test',
        ],
        [
            'nom'              => 'Compte En Attente',
            'email'            => 'attente@test.com',
            'pwd_hash'         => $pwdHash,
            'id_role'          => 2, // Utilisateur
            'statut'           => 'en_attente',
            'telephone'        => null,
            'adresse'          => null,
            'date_inscription' => $now,
            'motif_blocage'    => null,
        ],
        [
            'nom'              => 'Utilisateur 1',
            'email'            => 'utilisateur1@test.com',
            'pwd_hash'         => $pwdHash,
            'id_role'          => 2, // Utilisateur
            'statut'           => 'actif',
            'telephone'        => null,
            'adresse'          => null,
            'date_inscription' => '2026-12-08 02:39:04',
            'motif_blocage'    => null,
        ],
        [
            'nom'              => 'Visiteur Demo',
            'email'            => 'visiteur@test.com',
            'pwd_hash'         => $pwdHash,
            'id_role'          => 1, // Visiteur
            'statut'           => 'actif',
            'telephone'        => null,
            'adresse'          => null,
            'date_inscription' => $now,
            'motif_blocage'    => null,
        ],
    ];

    $stmtUser = $pdo->prepare(
        'INSERT OR IGNORE INTO utilisateur
         (nom, email, pwd_hash, id_role, statut, telephone, adresse, date_inscription, motif_blocage)
         VALUES (:nom, :email, :pwd_hash, :id_role, :statut, :telephone, :adresse, :date_inscription, :motif_blocage)'
    );

    foreach ($utilisateurs as $u) {
        $stmtUser->execute([
            ':nom'              => $u['nom'],
            ':email'            => $u['email'],
            ':pwd_hash'         => $u['pwd_hash'],
            ':id_role'          => $u['id_role'],
            ':statut'           => $u['statut'],
            ':telephone'        => $u['telephone'],
            ':adresse'          => $u['adresse'],
            ':date_inscription' => $u['date_inscription'],
            ':motif_blocage'    => $u['motif_blocage'],
        ]);
        echo "Utilisateur seedé : {$u['email']} (role={$roles[$u['id_role']]}, statut={$u['statut']})\n";
    }

    // 3. Exemple d'emprunt historique rendu
    $idLecteur = (int) $pdo->query("SELECT id FROM utilisateur WHERE email = 'lecteur@test.com'")->fetchColumn();
    $countEmp = (int) $pdo->query('SELECT COUNT(*) FROM emprunt')->fetchColumn();

    if ($idLecteur && $countEmp === 0) {
        $pdo->prepare(
            'INSERT INTO emprunt
             (id_livre, id_utilisateur, date_emp, date_retour_prevue, date_retour_effective, statut, nombre_renouvellements, date_validation, date_rendu, penalite, id_exemplaire)
             VALUES (:id_livre, :id_utilisateur, :date_emp, :date_retour_prevue, :date_retour_effective, :statut, :nombre_renouvellements, :date_validation, :date_rendu, :penalite, :id_exemplaire)'
        )->execute([
            ':id_livre'               => 4,
            ':id_utilisateur'         => $idLecteur,
            ':date_emp'               => '2026-12-08 02:28:53',
            ':date_retour_prevue'     => '2027-01-07 02:28:53',
            ':date_retour_effective'  => '2026-12-08 02:29:32',
            ':statut'                 => 'rendu',
            ':nombre_renouvellements' => 0,
            ':date_validation'        => '2026-12-08 02:28:53',
            ':date_rendu'             => '2026-12-08 02:29:32',
            ':penalite'               => 0.0,
            ':id_exemplaire'          => 4,
        ]);
        echo "Emprunt de démonstration seedé.\n";
    }

    // 4. TABLE COMMANDES
    $countCmd = (int) $pdo->query('SELECT COUNT(*) FROM commandes')->fetchColumn();

    if ($countCmd === 0) {
        $commandes = [
            ['client' => 'Rakoto Jean',  'montant' => 45000,  'statut' => 'en_attente', 'date_cmd' => '2026-12-10'],
            ['client' => 'Rasoa Marie',  'montant' => 120000, 'statut' => 'validee',    'date_cmd' => '2026-12-11'],
            ['client' => 'Randria Paul', 'montant' => 75500,  'statut' => 'livree',     'date_cmd' => '2026-12-12'],
            ['client' => 'Rabe Nirina',  'montant' => 30000,  'statut' => 'annulee',    'date_cmd' => '2026-12-13'],
            ['client' => 'Andria Lova',  'montant' => 250000, 'statut' => 'en_attente', 'date_cmd' => '2026-12-15'],
        ];

        $stmtCmd = $pdo->prepare(
            'INSERT INTO commandes (client, montant, statut, date_cmd)
             VALUES (:client, :montant, :statut, :date_cmd)'
        );

        foreach ($commandes as $cmd) {
            $stmtCmd->execute([
                ':client'   => $cmd['client'],
                ':montant'  => $cmd['montant'],
                ':statut'   => $cmd['statut'],
                ':date_cmd' => $cmd['date_cmd'],
            ]);
            echo "Commande seedée : {$cmd['client']} ({$cmd['montant']} Ar - {$cmd['statut']})\n";
        }
    }

    $pdo->commit();
    echo "Seed terminé avec succès (mot de passe commun : password123).\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, "Erreur lors du seed : " . $e->getMessage() . "\n");
    exit(1);
}
-- Migration 06 : Rôles garantis (les utilisateurs de test sont injectés via seed.php)
INSERT OR IGNORE INTO role (id, nom) VALUES
    (1, 'Visiteur'),
    (2, 'Utilisateur'),
    (3, 'Bibliothecaire'),
    (4, 'Administrateur');

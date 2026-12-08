-- Migration: comptes de demonstration (MySQL)
-- Mot de passe pour tous les comptes: password123

INSERT INTO utilisateur (nom, email, pwd_hash, id_role, statut, date_inscription)
SELECT 'Lecteur Demo', 'lecteur@test.com', '$2y$12$.s4M64s7/TegI8S22g.UDu.hIFK.fLPA3q3ZAOHFJe5t8YYyryFjm', r.id, 'actif', NOW()
FROM role r
WHERE r.nom = 'Utilisateur'
  AND NOT EXISTS (SELECT 1 FROM utilisateur u WHERE u.email = 'lecteur@test.com');

INSERT INTO utilisateur (nom, email, pwd_hash, id_role, statut, date_inscription)
SELECT 'Bibliothecaire Demo', 'bibliothecaire@test.com', '$2y$12$.s4M64s7/TegI8S22g.UDu.hIFK.fLPA3q3ZAOHFJe5t8YYyryFjm', r.id, 'actif', NOW()
FROM role r
WHERE r.nom = 'Bibliothecaire'
  AND NOT EXISTS (SELECT 1 FROM utilisateur u WHERE u.email = 'bibliothecaire@test.com');

INSERT INTO utilisateur (nom, email, pwd_hash, id_role, statut, date_inscription)
SELECT 'Compte En Attente', 'attente@test.com', '$2y$12$.s4M64s7/TegI8S22g.UDu.hIFK.fLPA3q3ZAOHFJe5t8YYyryFjm', r.id, 'en_attente', NOW()
FROM role r
WHERE r.nom = 'Utilisateur'
  AND NOT EXISTS (SELECT 1 FROM utilisateur u WHERE u.email = 'attente@test.com');

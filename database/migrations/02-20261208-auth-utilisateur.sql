-- Migration 02 : Authentification et profils utilisateurs
ALTER TABLE utilisateur ADD COLUMN statut TEXT NOT NULL DEFAULT 'en_attente';
ALTER TABLE utilisateur ADD COLUMN telephone TEXT;
ALTER TABLE utilisateur ADD COLUMN adresse TEXT;
ALTER TABLE utilisateur ADD COLUMN date_inscription TEXT;
ALTER TABLE utilisateur ADD COLUMN motif_blocage TEXT;

CREATE TABLE auth_token (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL,
    code TEXT NOT NULL,
    expire_le TEXT NOT NULL,
    cree_le TEXT NOT NULL,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id)
);

CREATE INDEX idx_auth_token_utilisateur ON auth_token (id_utilisateur);

INSERT OR IGNORE INTO role (id, nom) VALUES
    (1, 'Visiteur'),
    (2, 'Utilisateur'),
    (3, 'Bibliothecaire'),
    (4, 'Administrateur');

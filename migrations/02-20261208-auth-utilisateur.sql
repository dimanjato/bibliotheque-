-- Migration: module authentification (SQLite)
-- Cree la table des jetons d'authentification (reinitialisation du mot de passe)
-- et initialise les roles de base.

CREATE TABLE IF NOT EXISTS auth_token (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL,
    code TEXT NOT NULL,
    expire_le TEXT NOT NULL,
    cree_le TEXT NOT NULL,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id)
);

CREATE INDEX IF NOT EXISTS idx_auth_token_utilisateur ON auth_token (id_utilisateur);

INSERT OR IGNORE INTO role (nom) VALUES ('Visiteur');
INSERT OR IGNORE INTO role (nom) VALUES ('Utilisateur');
INSERT OR IGNORE INTO role (nom) VALUES ('Bibliothecaire');
INSERT OR IGNORE INTO role (nom) VALUES ('Administrateur');

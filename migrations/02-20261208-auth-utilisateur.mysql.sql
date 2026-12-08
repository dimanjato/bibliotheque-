-- Migration: module authentification (MySQL)
-- Cree la table des jetons d'authentification (reinitialisation du mot de passe)
-- et initialise les roles de base.

CREATE TABLE IF NOT EXISTS auth_token (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_utilisateur INT NOT NULL,
    code VARCHAR(10) NOT NULL,
    expire_le DATETIME NOT NULL,
    cree_le DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_auth_token_utilisateur (id_utilisateur),
    CONSTRAINT fk_auth_token_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO role (nom) VALUES ('Visiteur'), ('Utilisateur'), ('Bibliothecaire'), ('Administrateur');

-- Migration: espaces utilisateur et bibliothecaire (MySQL)
-- Ajoute le statut des comptes, les exemplaires physiques, les favoris, les avis
-- et les parametres metier necessaires aux pages membres et staff.

ALTER TABLE utilisateur
    ADD COLUMN statut VARCHAR(30) NOT NULL DEFAULT 'en_attente',
    ADD COLUMN telephone VARCHAR(30) NULL,
    ADD COLUMN adresse VARCHAR(255) NULL,
    ADD COLUMN date_inscription DATETIME NULL,
    ADD COLUMN motif_blocage VARCHAR(255) NULL;

UPDATE utilisateur SET statut = 'actif' WHERE id_role IN (3, 4);
UPDATE utilisateur SET date_inscription = NOW() WHERE date_inscription IS NULL;

ALTER TABLE livre ADD COLUMN rayon VARCHAR(120) NULL;

ALTER TABLE emprunt
    ADD COLUMN statut VARCHAR(30) NOT NULL DEFAULT 'en_cours',
    ADD COLUMN nombre_renouvellements INT NOT NULL DEFAULT 0,
    ADD COLUMN date_validation DATETIME NULL,
    ADD COLUMN date_rendu DATETIME NULL,
    ADD COLUMN penalite DECIMAL(8, 2) NOT NULL DEFAULT 0,
    ADD COLUMN id_exemplaire INT NULL;

CREATE TABLE IF NOT EXISTS exemplaire (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_livre INT NOT NULL,
    code_inventaire VARCHAR(60) NOT NULL UNIQUE,
    etat VARCHAR(30) NOT NULL DEFAULT 'bon_etat',
    disponible TINYINT NOT NULL DEFAULT 1,
    cree_le DATETIME NOT NULL,
    CONSTRAINT fk_exemplaire_livre FOREIGN KEY (id_livre) REFERENCES livre(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS favori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur INT NOT NULL,
    id_livre INT NOT NULL,
    cree_le DATETIME NOT NULL,
    UNIQUE KEY uniq_favori (id_utilisateur, id_livre),
    CONSTRAINT fk_favori_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id),
    CONSTRAINT fk_favori_livre FOREIGN KEY (id_livre) REFERENCES livre(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS avis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_livre INT NOT NULL,
    id_utilisateur INT NOT NULL,
    note INT NOT NULL,
    commentaire TEXT NULL,
    cree_le DATETIME NOT NULL,
    UNIQUE KEY uniq_avis (id_livre, id_utilisateur),
    CONSTRAINT fk_avis_livre FOREIGN KEY (id_livre) REFERENCES livre(id),
    CONSTRAINT fk_avis_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS parametre (
    cle VARCHAR(60) PRIMARY KEY,
    valeur VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO parametre (cle, valeur) VALUES ('duree_emprunt_jours', '14');
INSERT IGNORE INTO parametre (cle, valeur) VALUES ('quota_emprunts', '5');
INSERT IGNORE INTO parametre (cle, valeur) VALUES ('duree_prolongation_jours', '7');
INSERT IGNORE INTO parametre (cle, valeur) VALUES ('max_renouvellements', '1');
INSERT IGNORE INTO parametre (cle, valeur) VALUES ('penalite_par_jour', '0.20');

INSERT INTO exemplaire (id_livre, code_inventaire, etat, disponible, cree_le)
SELECT l.id, CONCAT('EX-', LPAD(l.id, 4, '0'), '-A'), 'bon_etat', 1, NOW()
FROM livre l
WHERE NOT EXISTS (SELECT 1 FROM exemplaire e WHERE e.id_livre = l.id);

UPDATE livre SET rayon = 'Rayon A - Etagere 1' WHERE rayon IS NULL;

CREATE INDEX idx_emprunt_utilisateur ON emprunt (id_utilisateur);
CREATE INDEX idx_emprunt_livre ON emprunt (id_livre);
CREATE INDEX idx_emprunt_statut ON emprunt (statut);
CREATE INDEX idx_exemplaire_livre ON exemplaire (id_livre);
CREATE INDEX idx_favori_utilisateur ON favori (id_utilisateur);
CREATE INDEX idx_avis_livre ON avis (id_livre);

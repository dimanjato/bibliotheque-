-- Migration: espaces utilisateur et bibliothecaire (SQLite)
-- Ajoute le statut des comptes, les exemplaires physiques, les favoris, les avis
-- et les parametres metier necessaires aux pages membres et staff.

ALTER TABLE utilisateur ADD COLUMN statut TEXT NOT NULL DEFAULT 'en_attente';
ALTER TABLE utilisateur ADD COLUMN telephone TEXT;
ALTER TABLE utilisateur ADD COLUMN adresse TEXT;
ALTER TABLE utilisateur ADD COLUMN date_inscription TEXT;
ALTER TABLE utilisateur ADD COLUMN motif_blocage TEXT;

UPDATE utilisateur SET statut = 'actif' WHERE id_role IN (3, 4);
UPDATE utilisateur SET date_inscription = datetime('now') WHERE date_inscription IS NULL;

ALTER TABLE livre ADD COLUMN rayon TEXT;

ALTER TABLE emprunt ADD COLUMN statut TEXT NOT NULL DEFAULT 'en_cours';
ALTER TABLE emprunt ADD COLUMN nombre_renouvellements INTEGER NOT NULL DEFAULT 0;
ALTER TABLE emprunt ADD COLUMN date_validation TEXT;
ALTER TABLE emprunt ADD COLUMN date_rendu TEXT;
ALTER TABLE emprunt ADD COLUMN penalite REAL NOT NULL DEFAULT 0;
ALTER TABLE emprunt ADD COLUMN id_exemplaire INTEGER;

CREATE TABLE IF NOT EXISTS exemplaire (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_livre INTEGER NOT NULL,
    code_inventaire TEXT NOT NULL UNIQUE,
    etat TEXT NOT NULL DEFAULT 'bon_etat',
    disponible INTEGER NOT NULL DEFAULT 1,
    cree_le TEXT NOT NULL,
    FOREIGN KEY (id_livre) REFERENCES livre(id)
);

CREATE TABLE IF NOT EXISTS favori (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL,
    id_livre INTEGER NOT NULL,
    cree_le TEXT NOT NULL,
    UNIQUE (id_utilisateur, id_livre),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id),
    FOREIGN KEY (id_livre) REFERENCES livre(id)
);

CREATE TABLE IF NOT EXISTS avis (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_livre INTEGER NOT NULL,
    id_utilisateur INTEGER NOT NULL,
    note INTEGER NOT NULL,
    commentaire TEXT,
    cree_le TEXT NOT NULL,
    UNIQUE (id_livre, id_utilisateur),
    FOREIGN KEY (id_livre) REFERENCES livre(id),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id)
);

CREATE TABLE IF NOT EXISTS parametre (
    cle TEXT PRIMARY KEY,
    valeur TEXT NOT NULL
);

INSERT OR IGNORE INTO parametre (cle, valeur) VALUES ('duree_emprunt_jours', '14');
INSERT OR IGNORE INTO parametre (cle, valeur) VALUES ('quota_emprunts', '5');
INSERT OR IGNORE INTO parametre (cle, valeur) VALUES ('duree_prolongation_jours', '7');
INSERT OR IGNORE INTO parametre (cle, valeur) VALUES ('max_renouvellements', '1');
INSERT OR IGNORE INTO parametre (cle, valeur) VALUES ('penalite_par_jour', '0.20');

INSERT INTO exemplaire (id_livre, code_inventaire, etat, disponible, cree_le)
SELECT l.id, 'EX-' || printf('%04d', l.id) || '-A', 'bon_etat', 1, datetime('now')
FROM livre l
WHERE NOT EXISTS (SELECT 1 FROM exemplaire e WHERE e.id_livre = l.id);

UPDATE livre SET rayon = 'Rayon A - Etagere 1' WHERE rayon IS NULL;

CREATE INDEX IF NOT EXISTS idx_emprunt_utilisateur ON emprunt (id_utilisateur);
CREATE INDEX IF NOT EXISTS idx_emprunt_livre ON emprunt (id_livre);
CREATE INDEX IF NOT EXISTS idx_emprunt_statut ON emprunt (statut);
CREATE INDEX IF NOT EXISTS idx_exemplaire_livre ON exemplaire (id_livre);
CREATE INDEX IF NOT EXISTS idx_favori_utilisateur ON favori (id_utilisateur);
CREATE INDEX IF NOT EXISTS idx_avis_livre ON avis (id_livre);

-- Migration: espace administrateur et referentiels du catalogue (SQLite).

CREATE TABLE IF NOT EXISTS categorie (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

INSERT OR IGNORE INTO categorie (nom) VALUES ('Non classe');

ALTER TABLE genre ADD COLUMN id_categorie INTEGER REFERENCES categorie(id);

UPDATE genre
SET id_categorie = (SELECT id FROM categorie WHERE nom = 'Non classe')
WHERE id_categorie IS NULL;

CREATE TABLE IF NOT EXISTS rayon (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

INSERT OR IGNORE INTO rayon (nom)
SELECT DISTINCT TRIM(livre.rayon)
FROM livre
WHERE livre.rayon IS NOT NULL AND TRIM(livre.rayon) <> '';

ALTER TABLE livre ADD COLUMN id_rayon INTEGER REFERENCES rayon(id);

UPDATE livre
SET id_rayon = (SELECT rayon.id FROM rayon WHERE rayon.nom = TRIM(livre.rayon))
WHERE livre.rayon IS NOT NULL AND TRIM(livre.rayon) <> '';

CREATE INDEX IF NOT EXISTS idx_genre_categorie ON genre (id_categorie);
CREATE INDEX IF NOT EXISTS idx_livre_rayon ON livre (id_rayon);

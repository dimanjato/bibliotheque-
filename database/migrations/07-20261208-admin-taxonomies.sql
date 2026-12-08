-- Migration 07 : Catégories et rayons normalisés
CREATE TABLE categorie (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

CREATE TABLE rayon (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

ALTER TABLE genre ADD COLUMN id_categorie INTEGER REFERENCES categorie(id);
ALTER TABLE livre ADD COLUMN id_rayon INTEGER REFERENCES rayon(id);

CREATE INDEX idx_genre_categorie ON genre (id_categorie);
CREATE INDEX idx_livre_rayon ON livre (id_rayon);

INSERT OR IGNORE INTO categorie (id, nom) VALUES (1, 'Non classe');
INSERT OR IGNORE INTO rayon (id, nom) VALUES (1, 'Rayon A - Etagere 1');

UPDATE genre SET id_categorie = 1 WHERE id_categorie IS NULL;
UPDATE livre SET id_rayon = 1 WHERE id_rayon IS NULL;

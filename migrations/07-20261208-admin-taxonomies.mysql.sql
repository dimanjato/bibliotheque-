-- Migration: espace administrateur et referentiels du catalogue (MySQL).

CREATE TABLE IF NOT EXISTS categorie (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO categorie (nom) VALUES ('Non classe');

ALTER TABLE genre
    ADD COLUMN id_categorie INT NULL,
    ADD CONSTRAINT fk_genre_categorie FOREIGN KEY (id_categorie) REFERENCES categorie(id);

UPDATE genre
SET id_categorie = (SELECT id FROM categorie WHERE nom = 'Non classe' LIMIT 1)
WHERE id_categorie IS NULL;

CREATE TABLE IF NOT EXISTS rayon (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO rayon (nom)
SELECT DISTINCT TRIM(livre.rayon)
FROM livre
WHERE livre.rayon IS NOT NULL AND TRIM(livre.rayon) <> '';

ALTER TABLE livre
    ADD COLUMN id_rayon INT NULL,
    ADD CONSTRAINT fk_livre_rayon FOREIGN KEY (id_rayon) REFERENCES rayon(id);

UPDATE livre
INNER JOIN rayon ON rayon.nom = TRIM(livre.rayon)
SET livre.id_rayon = rayon.id
WHERE livre.rayon IS NOT NULL AND TRIM(livre.rayon) <> '';

CREATE INDEX idx_genre_categorie ON genre (id_categorie);
CREATE INDEX idx_livre_rayon ON livre (id_rayon);

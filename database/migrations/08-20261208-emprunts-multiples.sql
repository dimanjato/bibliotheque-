DROP TABLE IF EXISTS emprunt_livre;
ALTER TABLE emprunt ADD COLUMN validation_non_lue INTEGER NOT NULL DEFAULT 1;

CREATE TABLE emprunt_livre (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_emprunt INTEGER NOT NULL,
    id_livre INTEGER NOT NULL,
    id_exemplaire INTEGER,
    statut TEXT NOT NULL,
    date_retour_effective TEXT,
    penalite REAL NOT NULL DEFAULT 0,
    etat_retour TEXT,
    UNIQUE (id_emprunt, id_livre),
    FOREIGN KEY (id_emprunt) REFERENCES emprunt(id),
    FOREIGN KEY (id_livre) REFERENCES livre(id),
    FOREIGN KEY (id_exemplaire) REFERENCES exemplaire(id)
);

INSERT INTO emprunt_livre
    (id_emprunt, id_livre, id_exemplaire, statut, date_retour_effective, penalite)
SELECT id, id_livre, id_exemplaire, statut, date_retour_effective, penalite
FROM emprunt;

CREATE INDEX idx_emprunt_livre_emprunt ON emprunt_livre (id_emprunt);
CREATE INDEX idx_emprunt_livre_livre ON emprunt_livre (id_livre);
CREATE INDEX idx_emprunt_livre_exemplaire ON emprunt_livre (id_exemplaire);

CREATE TABLE IF NOT EXISTS etat_livre (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS livre_etat (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_livre INTEGER NOT NULL REFERENCES livre(id),
    daty TEXT NOT NULL,
    id_etat INTEGER NOT NULL REFERENCES etat_livre(id),
    raison TEXT
);

INSERT OR IGNORE INTO etat_livre (libelle) VALUES ('Actif');
INSERT OR IGNORE INTO etat_livre (libelle) VALUES ('Supprime');

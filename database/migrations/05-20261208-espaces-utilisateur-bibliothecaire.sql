-- Migration 05 : Exemplaires, emprunts avancés, favoris, avis et paramètres
ALTER TABLE emprunt ADD COLUMN statut TEXT NOT NULL DEFAULT 'en_cours';
ALTER TABLE emprunt ADD COLUMN nombre_renouvellements INTEGER NOT NULL DEFAULT 0;
ALTER TABLE emprunt ADD COLUMN date_validation TEXT;
ALTER TABLE emprunt ADD COLUMN date_rendu TEXT;
ALTER TABLE emprunt ADD COLUMN penalite REAL NOT NULL DEFAULT 0;
ALTER TABLE emprunt ADD COLUMN id_exemplaire INTEGER;

CREATE TABLE exemplaire (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_livre INTEGER NOT NULL,
    code_inventaire TEXT NOT NULL UNIQUE,
    etat TEXT NOT NULL DEFAULT 'bon_etat',
    disponible INTEGER NOT NULL DEFAULT 1,
    cree_le TEXT NOT NULL,
    FOREIGN KEY (id_livre) REFERENCES livre(id)
);

CREATE TABLE favori (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL,
    id_livre INTEGER NOT NULL,
    cree_le TEXT NOT NULL,
    UNIQUE (id_utilisateur, id_livre),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id),
    FOREIGN KEY (id_livre) REFERENCES livre(id)
);

CREATE TABLE avis (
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

CREATE TABLE parametre (
    cle TEXT PRIMARY KEY,
    valeur TEXT NOT NULL
);

CREATE INDEX idx_emprunt_utilisateur ON emprunt (id_utilisateur);
CREATE INDEX idx_emprunt_livre ON emprunt (id_livre);
CREATE INDEX idx_emprunt_statut ON emprunt (statut);
CREATE INDEX idx_exemplaire_livre ON exemplaire (id_livre);
CREATE INDEX idx_favori_utilisateur ON favori (id_utilisateur);
CREATE INDEX idx_avis_livre ON avis (id_livre);

INSERT OR IGNORE INTO parametre (cle, valeur) VALUES
    ('duree_emprunt_jours', '30'),
    ('quota_emprunts', '5'),
    ('duree_prolongation_jours', '3'),
    ('max_renouvellements', '1'),
    ('penalite_par_jour', '0.20');

INSERT OR IGNORE INTO exemplaire (id, id_livre, code_inventaire, etat, disponible, cree_le) VALUES
    (1, 1, 'EX-0001-A', 'bon_etat', 1, '2026-12-08 02:32:47'),
    (2, 2, 'EX-0002-A', 'bon_etat', 1, '2026-12-08 02:32:47'),
    (3, 3, 'EX-0003-A', 'bon_etat', 1, '2026-12-08 02:32:47'),
    (4, 4, 'EX-0004-A', 'bon_etat', 1, '2026-12-08 02:32:47'),
    (5, 5, 'EX-0005-A', 'bon_etat', 1, '2026-12-08 02:32:47'),
    (6, 6, 'EX-0006-A', 'bon_etat', 1, '2026-12-08 02:32:47'),
    (7, 7, 'EX-0007-A', 'bon_etat', 1, '2026-12-08 02:32:47'),
    (8, 8, 'EX-0008-A', 'bon_etat', 1, '2026-12-08 02:32:47');
